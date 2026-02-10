<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing inbound emails.
 *
 * Usage:
 *
 *     $messages = $client->inbound->list(['domain_id' => 'dom_123']);
 *     $message  = $client->inbound->get('msg_456');
 */
class Inbound
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * List inbound emails with optional filtering.
     *
     * @param array<string, mixed> $params {
     *     @type int    $limit     Number of results.
     *     @type int    $offset    Offset for pagination.
     *     @type string $domain_id Filter by domain ID.
     *     @type string $status    Filter by status.
     * }
     *
     * @return Response Paginated list of inbound emails.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/inbound', $params);
    }

    /**
     * Get a specific inbound email by ID.
     *
     * @param string $id The inbound email ID.
     *
     * @return Response Inbound email details.
     */
    public function get(string $id): Response
    {
        return $this->http->get("v1/inbound/{$id}");
    }

    /**
     * Delete an inbound email.
     *
     * @param string $id The inbound email ID.
     *
     * @return Response Deletion confirmation.
     */
    public function delete(string $id): Response
    {
        return $this->http->delete("v1/inbound/{$id}");
    }
}
