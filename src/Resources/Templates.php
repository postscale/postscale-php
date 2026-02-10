<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for managing email templates.
 *
 * Templates allow you to define reusable email content with variable substitution.
 *
 * Usage:
 *
 *     $template = $client->templates->create([
 *         'name'      => 'Welcome Email',
 *         'subject'   => 'Welcome, {{name}}!',
 *         'html_body' => '<h1>Welcome, {{name}}!</h1>',
 *     ]);
 */
class Templates
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Create a new template.
     *
     * @param array<string, mixed> $params {
     *     @type string $name      Template name (required).
     *     @type string $subject   Email subject line (required).
     *     @type string $html_body HTML body content.
     *     @type string $text_body Plain text body content.
     * }
     *
     * @return Response The created template.
     */
    public function create(array $params): Response
    {
        return $this->http->post('v1/templates', $params);
    }

    /**
     * List templates.
     *
     * @param array<string, mixed> $params {
     *     @type int $limit  Number of results.
     *     @type int $offset Offset for pagination.
     * }
     *
     * @return Response Paginated list of templates.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/templates', $params);
    }

    /**
     * Get a specific template by ID.
     *
     * @param string $id The template ID.
     *
     * @return Response Template details.
     */
    public function get(string $id): Response
    {
        return $this->http->get("v1/templates/{$id}");
    }

    /**
     * Update a template.
     *
     * @param string               $id     The template ID.
     * @param array<string, mixed> $params Fields to update.
     *
     * @return Response The updated template.
     */
    public function update(string $id, array $params): Response
    {
        return $this->http->patch("v1/templates/{$id}", $params);
    }

    /**
     * Delete a template.
     *
     * @param string $id The template ID.
     *
     * @return Response Deletion confirmation.
     */
    public function delete(string $id): Response
    {
        return $this->http->delete("v1/templates/{$id}");
    }

    /**
     * Preview a template with sample data.
     *
     * @param string               $id     The template ID.
     * @param array<string, mixed> $params Preview data for variable substitution.
     *
     * @return Response Rendered template preview.
     */
    public function preview(string $id, array $params = []): Response
    {
        return $this->http->post("v1/templates/{$id}/preview", $params);
    }
}
