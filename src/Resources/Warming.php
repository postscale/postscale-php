<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing domain IP warming.
 *
 * All warming endpoints are scoped to a specific domain.
 *
 * Usage:
 *
 *     $status  = $client->warming->status('dom_123');
 *     $history = $client->warming->history('dom_123');
 *     $client->warming->start('dom_123');
 */
class Warming
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Get the current warming status for a domain.
     *
     * @param string $domainId The domain ID.
     *
     * @return Response Current warming status and progress.
     */
    public function status(string $domainId): Response
    {
        return $this->http->get("v1/domains/{$domainId}/warming");
    }

    /**
     * Get the warming history for a domain.
     *
     * @param string $domainId The domain ID.
     *
     * @return Response Historical warming data.
     */
    public function history(string $domainId): Response
    {
        return $this->http->get("v1/domains/{$domainId}/warming/history");
    }

    /**
     * Start warming for a domain.
     *
     * @param string $domainId The domain ID.
     *
     * @return Response Confirmation that warming has started.
     */
    public function start(string $domainId): Response
    {
        return $this->http->post("v1/domains/{$domainId}/warming/start");
    }

    /**
     * Pause warming for a domain.
     *
     * @param string $domainId The domain ID.
     *
     * @return Response Confirmation that warming has been paused.
     */
    public function pause(string $domainId): Response
    {
        return $this->http->post("v1/domains/{$domainId}/warming/pause");
    }

    /**
     * Resume warming for a domain.
     *
     * @param string $domainId The domain ID.
     *
     * @return Response Confirmation that warming has been resumed.
     */
    public function resume(string $domainId): Response
    {
        return $this->http->post("v1/domains/{$domainId}/warming/resume");
    }
}
