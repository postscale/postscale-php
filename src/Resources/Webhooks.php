<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing webhook endpoints.
 *
 * Webhooks receive real-time event notifications for email delivery, bounces, etc.
 *
 * Usage:
 *
 *     $webhook = $client->webhooks->create([
 *         'url'    => 'https://yourapp.com/webhooks/postscale',
 *         'events' => ['email.delivered', 'email.bounced'],
 *     ]);
 */
class Webhooks
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Create a new webhook endpoint.
     *
     * @param array<string, mixed> $params Webhook configuration including url and events.
     *
     * @return Response The created webhook.
     */
    public function create(array $params): Response
    {
        return $this->http->post('v1/webhooks', $params);
    }

    /**
     * List webhook endpoints.
     *
     * @param array<string, mixed> $params {
     *     @type int $limit  Number of results.
     *     @type int $offset Offset for pagination.
     * }
     *
     * @return Response Paginated list of webhooks.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/webhooks', $params);
    }

    /**
     * Get a specific webhook by ID.
     *
     * @param string $id The webhook ID.
     *
     * @return Response Webhook details.
     */
    public function get(string $id): Response
    {
        return $this->http->get("v1/webhooks/{$id}");
    }

    /**
     * Update a webhook endpoint.
     *
     * @param string               $id     The webhook ID.
     * @param array<string, mixed> $params Fields to update.
     *
     * @return Response The updated webhook.
     */
    public function update(string $id, array $params): Response
    {
        return $this->http->patch("v1/webhooks/{$id}", $params);
    }

    /**
     * Delete a webhook endpoint.
     *
     * @param string $id The webhook ID.
     *
     * @return Response Deletion confirmation.
     */
    public function delete(string $id): Response
    {
        return $this->http->delete("v1/webhooks/{$id}");
    }
}
