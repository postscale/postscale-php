<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing DKIM keys on a domain.
 *
 * Usage:
 *
 *     $keys = $client->dkim->list('domain_123');
 *     $client->dkim->generate('domain_123', ['selector' => 'key1']);
 */
class Dkim
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Generate a new DKIM key for a domain.
     *
     * @param string               $domainId The domain ID.
     * @param array<string, mixed> $params   {
     *     @type string $selector The DKIM selector name.
     * }
     *
     * @return Response The generated DKIM key details.
     */
    public function generate(string $domainId, array $params = []): Response
    {
        return $this->http->post("v1/domains/{$domainId}/dkim", $params);
    }

    /**
     * List DKIM keys for a domain.
     *
     * @param string $domainId The domain ID.
     *
     * @return Response List of DKIM keys.
     */
    public function list(string $domainId): Response
    {
        return $this->http->get("v1/domains/{$domainId}/dkim");
    }

    /**
     * Rotate DKIM keys for a domain.
     *
     * @param string               $domainId The domain ID.
     * @param array<string, mixed> $params   {
     *     @type string $old_selector The current selector to rotate from (required).
     *     @type string $new_selector The new selector to rotate to (required).
     * }
     *
     * @return Response The new DKIM key details.
     */
    public function rotate(string $domainId, array $params): Response
    {
        return $this->http->post("v1/domains/{$domainId}/dkim/rotate", $params);
    }

    /**
     * Deactivate a DKIM key.
     *
     * @param string $domainId The domain ID.
     * @param string $selector The DKIM selector to deactivate.
     *
     * @return Response Deactivation confirmation.
     */
    public function deactivate(string $domainId, string $selector): Response
    {
        return $this->http->delete("v1/domains/{$domainId}/dkim/{$selector}");
    }
}
