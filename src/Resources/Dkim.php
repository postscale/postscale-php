<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for managing DKIM keys on a domain.
 */
class Dkim extends Resource
{
    /**
     * @param array<string, mixed> $params
     */
    public function generate(string $domainId, array $params = []): Result
    {
        return $this->http->post('/v1/domains/' . $this->encode($domainId) . '/dkim', $params);
    }

    public function list(string $domainId): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($domainId) . '/dkim');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function rotate(string $domainId, array $params): Result
    {
        return $this->http->post('/v1/domains/' . $this->encode($domainId) . '/dkim/rotate', $params);
    }

    public function deactivate(string $domainId, string $selector): Result
    {
        return $this->http->delete('/v1/domains/' . $this->encode($domainId) . '/dkim/' . $this->encode($selector));
    }
}
