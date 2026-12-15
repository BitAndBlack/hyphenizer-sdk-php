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

use Http\Discovery\Strategy\DiscoveryStrategy;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Forces the SDK to use the recording client and Nyholm factories.
 */
final class TestingDiscoveryStrategy implements DiscoveryStrategy
{
    /**
     * @param string $type
     * @return array<int, array<string, mixed>>
     */
    public static function getCandidates($type): array
    {
        if (ClientInterface::class === $type) {
            return [
                [
                    'class' => RecordingClient::class,
                ],
            ];
        }

        if (RequestFactoryInterface::class === $type || StreamFactoryInterface::class === $type) {
            return [
                [
                    'class' => static fn (): Psr17Factory => new Psr17Factory(),
                ],
            ];
        }

        return [];
    }
}
