<?php

declare(strict_types=1);

namespace Postscale;

/**
 * Static factory for the Postscale PHP SDK.
 */
final class Postscale
{
    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function client(?string $apiKey = null, array $options = []): Client
    {
        return new Client($apiKey, $options);
    }

    public static function version(): string
    {
        return Client::version();
    }
}
