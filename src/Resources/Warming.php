<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for managing domain IP warming.
 */
class Warming extends Resource
{
    public function getStatus(string $domainId): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($domainId) . '/warming');
    }

    /**
     * Backward-compatible alias for getStatus().
     */
    public function status(string $domainId): Result
    {
        return $this->getStatus($domainId);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function history(string $domainId, array $params = []): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($domainId) . '/warming/history', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function start(string $domainId, array $params = []): Result
    {
        return $this->http->post('/v1/domains/' . $this->encode($domainId) . '/warming/start', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function pause(string $domainId, array $params = []): Result
    {
        return $this->http->post('/v1/domains/' . $this->encode($domainId) . '/warming/pause', $params);
    }

    public function resume(string $domainId): Result
    {
        return $this->http->post('/v1/domains/' . $this->encode($domainId) . '/warming/resume');
    }
}
