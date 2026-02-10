<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing the email suppression list.
 *
 * Suppressed addresses are automatically excluded from future sends.
 *
 * Usage:
 *
 *     $result = $client->suppressions->check('bounced@example.com');
 *     $client->suppressions->add(['email' => 'bounced@example.com', 'reason' => 'hard_bounce']);
 */
class Suppressions
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * List suppressed email addresses.
     *
     * @param array<string, mixed> $params {
     *     @type int $limit  Number of results.
     *     @type int $offset Offset for pagination.
     * }
     *
     * @return Response Paginated list of suppressions.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/suppressions', $params);
    }

    /**
     * Check if an email address is suppressed.
     *
     * @param string $email The email address to check.
     *
     * @return Response Suppression status for the address.
     */
    public function check(string $email): Response
    {
        return $this->http->get('v1/suppressions/check', ['email' => $email]);
    }

    /**
     * Add an email address to the suppression list.
     *
     * @param array<string, mixed> $params {
     *     @type string $email  The email address to suppress (required).
     *     @type string $reason Reason for suppression.
     * }
     *
     * @return Response The created suppression entry.
     */
    public function add(array $params): Response
    {
        return $this->http->post('v1/suppressions', $params);
    }

    /**
     * Remove an email address from the suppression list.
     *
     * @param string $email The email address to unsuppress.
     *
     * @return Response Removal confirmation.
     */
    public function remove(string $email): Response
    {
        return $this->http->delete("v1/suppressions/{$email}");
    }
}
