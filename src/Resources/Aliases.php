<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing email aliases.
 *
 * Usage:
 *
 *     $alias = $client->aliases->create(['alias' => 'support@example.com', ...]);
 *     $aliases = $client->aliases->list(['domain_id' => 'dom_123']);
 */
class Aliases
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Create a new alias.
     *
     * @param array<string, mixed> $params Alias configuration.
     *
     * @return Response The created alias.
     */
    public function create(array $params): Response
    {
        return $this->http->post('v1/aliases', $params);
    }

    /**
     * List aliases with optional filtering.
     *
     * @param array<string, mixed> $params {
     *     @type int    $limit     Number of results.
     *     @type int    $offset    Offset for pagination.
     *     @type string $domain_id Filter by domain ID.
     * }
     *
     * @return Response Paginated list of aliases.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/aliases', $params);
    }

    /**
     * Get a specific alias by ID.
     *
     * @param string $id The alias ID.
     *
     * @return Response Alias details.
     */
    public function get(string $id): Response
    {
        return $this->http->get("v1/aliases/{$id}");
    }

    /**
     * Update an alias.
     *
     * @param string               $id     The alias ID.
     * @param array<string, mixed> $params Fields to update.
     *
     * @return Response The updated alias.
     */
    public function update(string $id, array $params): Response
    {
        return $this->http->patch("v1/aliases/{$id}", $params);
    }

    /**
     * Delete an alias.
     *
     * @param string $id The alias ID.
     *
     * @return Response Deletion confirmation.
     */
    public function delete(string $id): Response
    {
        return $this->http->delete("v1/aliases/{$id}");
    }
}
