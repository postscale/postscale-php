<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing API keys.
 *
 * Usage:
 *
 *     $keys = $client->apiKeys->list();
 *     $key  = $client->apiKeys->create(['name' => 'Production']);
 */
class ApiKeys
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Create a new API key.
     *
     * @param array<string, mixed> $params API key configuration.
     *
     * @return Response The created API key (includes the full key value only on creation).
     */
    public function create(array $params): Response
    {
        return $this->http->post('v1/api-keys', $params);
    }

    /**
     * List API keys.
     *
     * @param array<string, mixed> $params {
     *     @type int $limit  Number of results.
     *     @type int $offset Offset for pagination.
     * }
     *
     * @return Response Paginated list of API keys.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/api-keys', $params);
    }

    /**
     * Get a specific API key by ID.
     *
     * @param string $id The API key ID.
     *
     * @return Response API key details (key value is masked).
     */
    public function get(string $id): Response
    {
        return $this->http->get("v1/api-keys/{$id}");
    }

    /**
     * Update an API key.
     *
     * @param string               $id     The API key ID.
     * @param array<string, mixed> $params Fields to update.
     *
     * @return Response The updated API key.
     */
    public function update(string $id, array $params): Response
    {
        return $this->http->patch("v1/api-keys/{$id}", $params);
    }

    /**
     * Delete an API key.
     *
     * @param string $id The API key ID.
     *
     * @return Response Deletion confirmation.
     */
    public function delete(string $id): Response
    {
        return $this->http->delete("v1/api-keys/{$id}");
    }
}
