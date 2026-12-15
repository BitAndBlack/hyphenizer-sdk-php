<?php

/**
 * Bit&Black Hyphenizer SDK.
 *
 * @author Tobias Köngeter
 * @copyright Copyright © Bit&Black
 * @link https://www.bitandblack.com
 * @license MIT
 */

declare(strict_types=1);

namespace BitAndBlack\Hyphenizer\Sdk\Tests;

use BitAndBlack\Hyphenizer\Sdk\Api\Word;
use BitAndBlack\Hyphenizer\Sdk\Api\WordsPayload;
use BitAndBlack\Hyphenizer\Sdk\Api\WordsResponse;
use BitAndBlack\Hyphenizer\Sdk\HyphenizerClient;
use BitAndBlack\Hyphenizer\Sdk\Tests\Fixture\RecordingClient;
use BitAndBlack\Hyphenizer\Sdk\Tests\Fixture\TestingDiscoveryStrategy;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use PHPUnit\Framework\TestCase;
use Throwable;

final class HyphenizerClientTest extends TestCase
{
    protected function setUp(): void
    {
        Psr18ClientDiscovery::prependStrategy(TestingDiscoveryStrategy::class);
        Psr17FactoryDiscovery::prependStrategy(TestingDiscoveryStrategy::class);

        RecordingClient::$request = null;
        RecordingClient::$requests = [];
        RecordingClient::$responses = [];
        RecordingClient::$statusCode = 200;
        RecordingClient::$body = '{"status":200,"messages":[],"payload":{"words":{},"word":{}}}';
    }

    public function testMultipleWordsRequestSendsContentTypeHeader(): void
    {
        $client = new HyphenizerClient('test-token');

        try {
            $client->getMultipleWordsRequest(['Bodensee', 'Staubecken']);
        } catch (Throwable) {
            // The request is what we are interested in here.
        }

        self::assertNotNull(RecordingClient::$request);

        self::assertContains(
            RecordingClient::$request->getHeaderLine('Content-Type'),
            ['application/x-www-form-urlencoded', 'application/json'],
            'The API needs a content type to decode the request payload.'
        );
    }

    public function testSingleWordRequestPercentEncodesTheWord(): void
    {
        $client = new HyphenizerClient('test-token');

        try {
            $client->getSingleWordRequest('Bodensee/Felchen');
        } catch (Throwable) {
            // The request is what we are interested in here.
        }

        self::assertNotNull(RecordingClient::$request);

        self::assertStringContainsString(
            '/v2/words/Bodensee%2FFelchen',
            (string) RecordingClient::$request->getUri()
        );
    }

    public function testWordsHyphenatedPrefersApprovedPossibilityOverFirstPossibility(): void
    {
        $response = new WordsResponse(
            payload: new WordsPayload([
                'Bodensee' => [
                    new Word('Bod|ensee', 20, false, false),
                    new Word('Boden|see', 100, true, false),
                ],
            ])
        );

        $client = new HyphenizerClient('test-token');

        self::assertSame(
            [
                'Bodensee' => 'Boden|see',
            ],
            $client->getWordsHyphenatedFromWordsResponse($response, 50)
        );
    }

    public function testSingleWordHyphenatedPrefersApprovedPossibility(): void
    {
        RecordingClient::$body = (string) json_encode([
            'status' => 200,
            'messages' => [],
            'payload' => [
                'word' => [
                    'Bodensee' => [
                        [
                            'hyphenation' => 'Bod|ensee',
                            'score' => 20,
                            'approved' => false,
                            'hasTypo' => false,
                        ],
                        [
                            'hyphenation' => 'Boden|see',
                            'score' => 100,
                            'approved' => true,
                            'hasTypo' => false,
                        ],
                    ],
                ],
            ],
        ]);

        $client = new HyphenizerClient('test-token');

        $response = $client->getSingleWordRequest('Bodensee');
        self::assertCount(
            2,
            $response->getPayload()?->getWord()['Bodensee'] ?? []
        );

        self::assertSame(
            'Boden|see',
            $client->getSingleWordHyphenated('Bodensee', 50)
        );
    }

    public function testMultipleWordsRequestBatchesAndMergesResponses(): void
    {
        RecordingClient::$responses = [
            [
                'body' => (string) json_encode([
                    'status' => 200,
                    'messages' => [],
                    'payload' => [
                        'words' => [
                            'Bodensee' => [
                                [
                                    'hyphenation' => 'Boden|see',
                                    'score' => 100,
                                    'approved' => true,
                                    'hasTypo' => false,
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
            [
                'body' => (string) json_encode([
                    'status' => 200,
                    'messages' => [],
                    'payload' => [
                        'words' => [
                            'Staubecken' => [
                                [
                                    'hyphenation' => 'Stau|becken',
                                    'score' => 100,
                                    'approved' => true,
                                    'hasTypo' => false,
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ];

        $client = new HyphenizerClient('test-token');
        $client->setBatchSize(1);

        $response = $client->getMultipleWordsRequest(['Bodensee', 'Staubecken']);

        self::assertCount(2, RecordingClient::$requests);
        self::assertSame(['Bodensee', 'Staubecken'], array_keys($response->getPayload()?->getWords() ?? []));
        self::assertSame([], $client->getFailedWords());
    }

    public function testMultipleWordsRequestSkipsFailedBatchAndContinues(): void
    {
        RecordingClient::$responses = [
            [
                'exception' => new class('Idle timeout reached for "https://api.hyphenizer.com/v2/multiple-words".') extends \RuntimeException implements \Http\Client\Exception {
                },
            ],
            [
                'body' => (string) json_encode([
                    'status' => 200,
                    'messages' => [],
                    'payload' => [
                        'words' => [
                            'Staubecken' => [
                                [
                                    'hyphenation' => 'Stau|becken',
                                    'score' => 100,
                                    'approved' => true,
                                    'hasTypo' => false,
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ];

        $client = new HyphenizerClient('test-token');
        $client->setBatchSize(1);

        $response = $client->getMultipleWordsRequest(['Bodensee', 'Staubecken']);

        self::assertCount(2, RecordingClient::$requests);
        self::assertSame(['Staubecken'], array_keys($response->getPayload()?->getWords() ?? []));
        self::assertSame(['Bodensee'], $client->getFailedWords());
        self::assertNotEmpty($response->getMessages());
    }

    public function testMultipleWordsRequestThrowsWhenAllBatchesFail(): void
    {
        RecordingClient::$responses = [
            [
                'exception' => new class('Idle timeout reached for "https://api.hyphenizer.com/v2/multiple-words".') extends \RuntimeException implements \Http\Client\Exception {
                },
            ],
            [
                'exception' => new class('Idle timeout reached for "https://api.hyphenizer.com/v2/multiple-words".') extends \RuntimeException implements \Http\Client\Exception {
                },
            ],
        ];

        $client = new HyphenizerClient('test-token');
        $client->setBatchSize(1);

        $this->expectException(\BitAndBlack\Hyphenizer\Sdk\Exception\RequestException::class);
        $client->getMultipleWordsRequest(['Bodensee', 'Staubecken']);
    }

    public function testMultipleWordsRequestReturnsEmptyResponseForEmptyInput(): void
    {
        $client = new HyphenizerClient('test-token');

        $response = $client->getMultipleWordsRequest([]);

        self::assertSame([], RecordingClient::$requests);
        self::assertSame([], $response->getPayload()?->getWords() ?? []);
    }
}
