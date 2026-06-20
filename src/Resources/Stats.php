<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for retrieving domain email statistics.
 */
class Stats extends Resource
{
    /**
     * @param array<string, mixed> $params
     */
    public function aggregate(string $domainId, array $params = []): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($domainId) . '/stats', $params);
    }

    /**
     * Backward-compatible alias for aggregate().
     *
     * @param array<string, mixed> $params
     */
    public function get(string $domainId, array $params = []): Result
    {
        return $this->aggregate($domainId, $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function daily(string $domainId, array $params = []): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($domainId) . '/stats/daily', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function hourly(string $domainId, array $params = []): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($domainId) . '/stats/hourly', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function isp(string $domainId, array $params = []): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($domainId) . '/stats/isp', $params);
    }
}
