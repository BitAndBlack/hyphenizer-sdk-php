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

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Records outgoing requests and returns a configurable response.
 */
final class RecordingClient implements ClientInterface
{
    public static RequestInterface|null $request = null;

    public static int $statusCode = 200;

    public static string $body = '{"status":200,"messages":[],"payload":{"words":{},"word":{}}}';

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        self::$request = $request;

        return new Response(
            self::$statusCode,
            [
                'Content-Type' => 'application/json',
            ],
            self::$body,
        );
    }
}
