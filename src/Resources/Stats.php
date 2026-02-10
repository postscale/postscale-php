<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for retrieving domain email statistics.
 *
 * All stats endpoints are scoped to a specific domain.
 *
 * Usage:
 *
 *     $overview = $client->stats->get('dom_123', ['days' => 30]);
 *     $daily    = $client->stats->daily('dom_123', ['days' => 7]);
 */
class Stats
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Get aggregate statistics for a domain.
     *
     * @param string               $domainId The domain ID.
     * @param array<string, mixed> $params   {
     *     @type int $days Number of days to include (default varies by API).
     * }
     *
     * @return Response Aggregate stats for the domain.
     */
    public function get(string $domainId, array $params = []): Response
    {
        return $this->http->get("v1/domains/{$domainId}/stats", $params);
    }

    /**
     * Get daily statistics for a domain.
     *
     * @param string               $domainId The domain ID.
     * @param array<string, mixed> $params   {
     *     @type int $days Number of days to include.
     * }
     *
     * @return Response Daily stats breakdown.
     */
    public function daily(string $domainId, array $params = []): Response
    {
        return $this->http->get("v1/domains/{$domainId}/stats/daily", $params);
    }

    /**
     * Get hourly statistics for a domain.
     *
     * @param string               $domainId The domain ID.
     * @param array<string, mixed> $params   {
     *     @type int $hours Number of hours to include.
     * }
     *
     * @return Response Hourly stats breakdown.
     */
    public function hourly(string $domainId, array $params = []): Response
    {
        return $this->http->get("v1/domains/{$domainId}/stats/hourly", $params);
    }

    /**
     * Get ISP-level statistics for a domain.
     *
     * @param string               $domainId The domain ID.
     * @param array<string, mixed> $params   {
     *     @type int $days Number of days to include.
     * }
     *
     * @return Response Stats broken down by ISP/mailbox provider.
     */
    public function isp(string $domainId, array $params = []): Response
    {
        return $this->http->get("v1/domains/{$domainId}/stats/isp", $params);
    }
}
