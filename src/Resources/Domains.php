<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing sending domains.
 *
 * Usage:
 *
 *     $domain = $client->domains->create(['domain' => 'example.com']);
 *     $client->domains->verify($domain->id);
 */
class Domains
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Add a new domain.
     *
     * @param array<string, mixed> $params {
     *     @type string $domain            The domain name (required).
     *     @type string $type              Domain type.
     *     @type bool   $catch_all_enabled Whether to enable catch-all.
     * }
     *
     * @return Response The created domain.
     */
    public function create(array $params): Response
    {
        return $this->http->post('v1/domains', $params);
    }

    /**
     * List all domains.
     *
     * @param array<string, mixed> $params {
     *     @type int $limit  Number of results.
     *     @type int $offset Offset for pagination.
     * }
     *
     * @return Response Paginated list of domains.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/domains', $params);
    }

    /**
     * Get a specific domain by ID.
     *
     * @param string $id The domain ID.
     *
     * @return Response Domain details.
     */
    public function get(string $id): Response
    {
        return $this->http->get("v1/domains/{$id}");
    }

    /**
     * Update a domain.
     *
     * @param string               $id     The domain ID.
     * @param array<string, mixed> $params Fields to update.
     *
     * @return Response The updated domain.
     */
    public function update(string $id, array $params): Response
    {
        return $this->http->put("v1/domains/{$id}", $params);
    }

    /**
     * Delete a domain.
     *
     * @param string $id The domain ID.
     *
     * @return Response Deletion confirmation.
     */
    public function delete(string $id): Response
    {
        return $this->http->delete("v1/domains/{$id}");
    }

    /**
     * Verify a domain's DNS configuration.
     *
     * @param string $id The domain ID.
     *
     * @return Response Verification results.
     */
    public function verify(string $id): Response
    {
        return $this->http->post("v1/domains/{$id}/verify");
    }

    /**
     * Get the DNS records required for domain verification.
     *
     * @param string $id The domain ID.
     *
     * @return Response DNS records to configure.
     */
    public function dns(string $id): Response
    {
        return $this->http->get("v1/domains/{$id}/dns");
    }
}
