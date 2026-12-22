<?php

/**
 * Bit&Black Hyphenizer SDK.
 *
 * @author Tobias Köngeter
 * @copyright Copyright © Bit&Black
 * @link https://www.bitandblack.com
 * @license MIT
 */

namespace BitAndBlack\Hyphenizer\Sdk;

use BitAndBlack\Hyphenizer\Sdk\Api\Word;
use BitAndBlack\Hyphenizer\Sdk\Api\WordPayload;
use BitAndBlack\Hyphenizer\Sdk\Api\WordResponse;
use BitAndBlack\Hyphenizer\Sdk\Api\WordsAllPayload;
use BitAndBlack\Hyphenizer\Sdk\Api\WordsAllResponse;
use BitAndBlack\Hyphenizer\Sdk\Api\WordsPayload;
use BitAndBlack\Hyphenizer\Sdk\Api\WordsResponse;
use BitAndBlack\Hyphenizer\Sdk\Exception\RequestException;
use CuyZ\Valinor\Mapper\Source\Source;
use CuyZ\Valinor\MapperBuilder;
use Fig\Http\Message\StatusCodeInterface;
use Http\Client\Common\HttpMethodsClient;
use Http\Client\Common\HttpMethodsClientInterface;
use Http\Client\Exception as HttpClientException;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

class HyphenizerClient implements HyphenizerClientInterface, LoggerAwareInterface
{
    private readonly HttpMethodsClientInterface $httpMethodsClient;

    /**
     * @var array<int, string|int>
     */
    private array $wordsWithTypos = [];

    /**
     * @var array<int, string|int>
     */
    private array $failedWords = [];

    /**
     * @var positive-int
     */
    private readonly int $batchSize;

    private string $hyphenizerUrl = 'https://api.hyphenizer.com';

    private LoggerInterface $logger;

    /**
     * @param non-empty-string $token
     * @param non-empty-string|null $hyphenizerUrl
     * @param positive-int $batchSize
     */
    public function __construct(
        private readonly string $token,
        string|null $hyphenizerUrl = null,
        HttpMethodsClientInterface|null $httpMethodsClient = null,
        int $batchSize = 250,
    ) {
        $this->logger = new NullLogger();
        $this->httpMethodsClient = $httpMethodsClient ?? new HttpMethodsClient(
            Psr18ClientDiscovery::find(),
            Psr17FactoryDiscovery::findRequestFactory(),
            Psr17FactoryDiscovery::findStreamFactory(),
        );
        $this->hyphenizerUrl = $hyphenizerUrl ?? $this->hyphenizerUrl;
        $this->batchSize = max(1, $batchSize);
    }

    /**
     * @param non-empty-string $word
     * @throws RequestException
     */
    public function getSingleWordRequest(string $word): WordResponse
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ];

        try {
            $response = $this->httpMethodsClient->get(
                $this->hyphenizerUrl . '/v2/words/' . rawurlencode($word),
                $headers
            );
        } catch (HttpClientException $httpClientException) {
            throw new RequestException(previous: $httpClientException);
        }

        if ($response->getStatusCode() >= 400) {
            throw RequestException::causeStatusCode($response->getStatusCode());
        }

        $contents = $response->getBody()->getContents();
        $mapper = (new MapperBuilder())->mapper();

        try {
            $responseDecoded = $mapper->map(
                WordResponse::class,
                Source::json($contents)
            );
        } catch (Throwable $throwable) {
            throw RequestException::causeDecode($throwable);
        }

        return $responseDecoded;
    }

    /**
     * @param array<int, non-empty-string> $words
     * @throws RequestException
     */
    public function getMultipleWordsRequest(array $words): WordsResponse
    {
        $this->failedWords = [];

        if ([] === $words) {
            return new WordsResponse(
                payload: new WordsPayload([]),
            );
        }

        $batches = array_chunk($words, $this->batchSize);
        $batchesCount = count($batches);

        $mergedWords = [];
        $mergedMessages = [];
        $successfulBatches = 0;
        $lastException = null;

        foreach ($batches as $index => $batch) {
            $batchNumber = $index + 1;

            try {
                $wordsResponse = $this->requestMultipleWordsBatch($batch);
            } catch (RequestException $requestException) {
                $lastException = $requestException;
                array_push($this->failedWords, ...$batch);

                $this->logger->error('Hyphenizer batch {batch}/{batches} failed for {count} words: {message}', [
                    'batch' => $batchNumber,
                    'batches' => $batchesCount,
                    'count' => count($batch),
                    'message' => $requestException->getMessage(),
                    'words' => $batch,
                ]);

                continue;
            }

            $successfulBatches++;

            foreach ($wordsResponse->getMessages() as $message) {
                $mergedMessages[] = $message;
            }

            $payload = $wordsResponse->getPayload();

            if (null === $payload) {
                continue;
            }

            foreach ($payload->getWords() as $word => $wordHyphenations) {
                $mergedWords[$word] = $wordHyphenations;
            }
        }

        if (0 === $successfulBatches) {
            throw new RequestException(
                'Failed to request Hyphenizer API. All ' . $batchesCount . ' batch request(s) failed.',
                $lastException
            );
        }

        if ([] !== $this->failedWords) {
            $mergedMessages[] = 'Skipped ' . count($this->failedWords) . ' word(s) because ' . ($batchesCount - $successfulBatches) . ' batch request(s) failed.';
        }

        return new WordsResponse(
            StatusCodeInterface::STATUS_OK,
            array_values(array_unique($mergedMessages)),
            new WordsPayload($mergedWords)
        );
    }

    /**
     * @param array<int, non-empty-string> $words
     * @throws RequestException
     */
    private function requestMultipleWordsBatch(array $words): WordsResponse
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ];

        $body = http_build_query([
            'words' => $words,
        ]);

        try {
            $response = $this->httpMethodsClient->post($this->hyphenizerUrl . '/v2/multiple-words', $headers, $body);
        } catch (HttpClientException $httpClientException) {
            throw new RequestException(previous: $httpClientException);
        }

        if ($response->getStatusCode() >= 400) {
            throw RequestException::causeStatusCode($response->getStatusCode());
        }

        $contents = $response->getBody()->getContents();
        $mapper = (new MapperBuilder())->mapper();

        try {
            $wordsResponse = $mapper->map(
                WordsResponse::class,
                Source::json($contents)
            );
        } catch (Throwable $throwable) {
            throw RequestException::causeDecode($throwable);
        }

        return $wordsResponse;
    }

    /**
     * @throws RequestException
     */
    public function getWordsAllRequest(): WordsAllResponse
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->token,
        ];

        try {
            $response = $this->httpMethodsClient->post($this->hyphenizerUrl . '/v2/words', $headers);
        } catch (HttpClientException $httpClientException) {
            throw new RequestException(previous: $httpClientException);
        }

        if ($response->getStatusCode() >= StatusCodeInterface::STATUS_BAD_REQUEST) {
            throw RequestException::causeStatusCode($response->getStatusCode());
        }

        $contents = $response->getBody()->getContents();
        $mapper = (new MapperBuilder())->mapper();

        try {
            $allWordsResponse = $mapper->map(
                WordsAllResponse::class,
                Source::json($contents)
            );
        } catch (Throwable $throwable) {
            throw RequestException::causeDecode($throwable);
        }

        return $allWordsResponse;
    }

    /**
     * @param non-empty-string $word
     * @param int<0, 100> $minScoreRequired
     */
    public function getSingleWordHyphenated(string $word, int $minScoreRequired = 50): string
    {
        try {
            $singleWordRequest = $this->getSingleWordRequest($word);
        } catch (Exception $exception) {
            $this->logger->error('Failed hyphenation words with exception: {exception}.', [
                'exception' => $exception->getMessage(),
            ]);
            return $word;
        }

        if (StatusCodeInterface::STATUS_OK !== $singleWordRequest->getStatusCode()) {
            $this->logger->error('Failed hyphenation words because of status code: {code}.', [
                'code' => $singleWordRequest->getStatusCode(),
            ]);
            return $word;
        }

        $payload = $singleWordRequest->getPayload();

        if (!$payload instanceof WordPayload) {
            $this->logger->error('Failed hyphenation words (got empty payload).');
            return $word;
        }

        $hyphenationPossibilities = [];

        foreach ($payload->getWord() as $possibilities) {
            foreach ($possibilities as $possibility) {
                $hyphenationPossibilities[] = $possibility;
            }
        }

        $wordHyphenated = $this->pickBestWord($hyphenationPossibilities);

        if (null === $wordHyphenated) {
            $this->logger->error('Failed hyphenation words (word is missing from response).');
            return $word;
        }

        if (true === $wordHyphenated->hasTypo()) {
            $this->wordsWithTypos[] = $word;
            return $word;
        }

        if (false === $wordHyphenated->isApproved()
            && $wordHyphenated->getScore() < $minScoreRequired
        ) {
            return $word;
        }

        return $wordHyphenated->getHyphenation();
    }

    /**
     * @param array<int, non-empty-string> $words
     * @param int<0, 100> $minScoreRequired
     * @return array<non-empty-string|int, non-empty-string>
     */
    public function getWordsHyphenated(array $words, int $minScoreRequired = 50): array
    {
        try {
            $wordsResponse = $this->getMultipleWordsRequest($words);
        } catch (Exception $exception) {
            $this->logger->error('Failed hyphenation words with exception: {exception}.', [
                'exception' => $exception->getMessage(),
            ]);

            return array_combine(
                $words,
                $words,
            );
        }

        return $this->getWordsHyphenatedFromWordsResponse(
            $wordsResponse,
            $minScoreRequired
        );
    }

    /**
     * Both the multiple-words endpoint and the full-library endpoint carry the
     * same word map. Accepting both response types keeps the conversion logic in
     * one place and avoids duplicating it for callers of getWordsAllRequest().
     *
     * @param int<0, 100> $minScoreRequired
     * @return array<non-empty-string|int, non-empty-string>
     */
    public function getWordsHyphenatedFromWordsResponse(WordsResponse|WordsAllResponse $wordsResponse, int $minScoreRequired = 50): array
    {
        $wordsHyphenated = [];

        if (StatusCodeInterface::STATUS_OK !== $wordsResponse->getStatusCode()) {
            $this->logger->error('Failed hyphenation words because of status code: {code}.', [
                'code' => $wordsResponse->getStatusCode(),
            ]);
            return $wordsHyphenated;
        }

        $payload = $wordsResponse->getPayload();

        if (!$payload instanceof WordsPayload && !$payload instanceof WordsAllPayload) {
            $this->logger->error('Failed hyphenation words (got empty payload).');
            return $wordsHyphenated;
        }

        foreach ($payload->getWords() as $word => $hyphenationPossibilities) {
            $hyphenationPossibility = $this->pickBestWord($hyphenationPossibilities);

            if (null === $hyphenationPossibility) {
                continue;
            }

            if (true === $hyphenationPossibility->hasTypo()) {
                $this->wordsWithTypos[] = $word;
                continue;
            }

            if (false === $hyphenationPossibility->isApproved()
                && $hyphenationPossibility->getScore() < $minScoreRequired
            ) {
                continue;
            }

            $wordsHyphenated[$word] = $hyphenationPossibility->getHyphenation();
        }

        return $wordsHyphenated;
    }

    /**
     * Pick the best possibility: no typos first, approved next, then highest score.
     *
     * @param array<int, Word> $possibilities
     */
    private function pickBestWord(array $possibilities): Word|null
    {
        $best = null;

        foreach ($possibilities as $candidate) {
            if (null === $best) {
                $best = $candidate;
                continue;
            }

            if ($candidate->hasTypo() !== $best->hasTypo()) {
                if ($best->hasTypo()) {
                    $best = $candidate;
                }

                continue;
            }

            if ($candidate->isApproved() !== $best->isApproved()) {
                if ($candidate->isApproved()) {
                    $best = $candidate;
                }

                continue;
            }

            if ($candidate->getScore() > $best->getScore()) {
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * @return array<int, string|int>
     */
    public function getWordsWithTypos(): array
    {
        return $this->wordsWithTypos;
    }

    /**
     * Words from batches that failed during getMultipleWordsRequest().
     *
     * @return array<int, string|int>
     */
    public function getFailedWords(): array
    {
        return $this->failedWords;
    }

    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
}
