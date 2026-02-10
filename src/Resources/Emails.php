<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;
use Postscale\Response;

/**
 * Resource for sending and managing emails.
 *
 * Usage:
 *
 *     $result = $client->emails->send([
 *         'from'    => 'hello@yourapp.com',
 *         'to'      => ['user@example.com'],
 *         'subject' => 'Welcome!',
 *         'html'    => '<h1>Hello World</h1>',
 *     ]);
 */
class Emails
{
    private HttpClient $http;

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    /**
     * Send an email.
     *
     * @param array<string, mixed> $params {
     *     @type string          $from      Sender email address (required).
     *     @type string|string[] $to        Recipient(s) (required).
     *     @type string|string[] $cc        CC recipient(s).
     *     @type string|string[] $bcc       BCC recipient(s).
     *     @type string          $subject   Email subject (required).
     *     @type string          $html_body HTML body content.
     *     @type string          $text_body Plain text body content.
     *     @type array           $headers   Custom email headers.
     *     @type string[]        $tags      Tags for categorizing the email.
     *     @type array           $metadata  Key-value metadata.
     * }
     *
     * @return Response Response with message_id, status, warming_phase, remaining_today, remaining_this_hour.
     */
    public function send(array $params): Response
    {
        // Normalize `to` to an array.
        if (isset($params['to']) && is_string($params['to'])) {
            $params['to'] = [$params['to']];
        }

        // Allow `html` as a shorthand for `html_body`.
        if (isset($params['html']) && !isset($params['html_body'])) {
            $params['html_body'] = $params['html'];
            unset($params['html']);
        }

        // Allow `text` as a shorthand for `text_body`.
        if (isset($params['text']) && !isset($params['text_body'])) {
            $params['text_body'] = $params['text'];
            unset($params['text']);
        }

        return $this->http->post('v1/emails/send', $params);
    }

    /**
     * Send a batch of emails.
     *
     * @param array<int, array<string, mixed>> $emails Array of email objects (max 100).
     *
     * @return Response Response with batch results.
     */
    public function batch(array $emails): Response
    {
        return $this->http->post('v1/emails/batch', ['emails' => $emails]);
    }

    /**
     * List emails with optional filtering.
     *
     * @param array<string, mixed> $params {
     *     @type int    $limit     Number of results (default 20).
     *     @type int    $offset    Offset for pagination.
     *     @type string $from      Filter by sender address.
     *     @type string $to        Filter by recipient address.
     *     @type string $status    Filter by status.
     *     @type string $tag       Filter by tag.
     *     @type string $from_date Start date (ISO 8601).
     *     @type string $to_date   End date (ISO 8601).
     * }
     *
     * @return Response Paginated list of emails.
     */
    public function list(array $params = []): Response
    {
        return $this->http->get('v1/emails', $params);
    }

    /**
     * Get a specific email by ID.
     *
     * @param string $id The email ID.
     *
     * @return Response Email details.
     */
    public function get(string $id): Response
    {
        return $this->http->get("v1/emails/{$id}");
    }

    /**
     * Get events for a specific email.
     *
     * @param string $id The email ID.
     *
     * @return Response List of events for the email.
     */
    public function events(string $id): Response
    {
        return $this->http->get("v1/emails/{$id}/events");
    }
}
