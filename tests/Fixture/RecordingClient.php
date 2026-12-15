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

namespace BitAndBlack\Hyphenizer\Sdk\Tests\Fixture;

use Fig\Http\Message\StatusCodeInterface;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Records outgoing requests and returns a configurable response.
 */
final class RecordingClient implements ClientInterface
{
    public static RequestInterface|null $request = null;

    /**
     * @var array<int, RequestInterface>
     */
    public static array $requests = [];

    public static int $statusCode = StatusCodeInterface::STATUS_OK;

    public static string $body = '{"status":200,"messages":[],"payload":{"words":{},"word":{}}}';

    /**
     * @var array<int, array{
     *     statusCode?: int,
     *     body?: string,
     *     exception?: Throwable,
     * }>
     */
    public static array $responses = [];

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        self::$request = $request;
        self::$requests[] = $request;

        $index = count(self::$requests) - 1;
        $responseConfig = self::$responses[$index] ?? [];

        if (isset($responseConfig['exception'])) {
            throw $responseConfig['exception'];
        }

        return new Response(
            $responseConfig['statusCode'] ?? self::$statusCode,
            [
                'Content-Type' => 'application/json',
            ],
            $responseConfig['body'] ?? self::$body,
        );
    }
}
