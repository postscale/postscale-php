<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Attachment;
use Postscale\Result;

/**
 * Resource for sending and managing emails.
 */
class Emails extends Resource
{
    /**
     * @param array<string, mixed> $params API-native send request.
     */
    public function send(array $params): Result
    {
        if (isset($params['to']) && is_string($params['to'])) {
            $params['to'] = [$params['to']];
        }

        Attachment::validate($params['attachments'] ?? null);

        return $this->http->post('/v1/send', $params);
    }

    /**
     * @param array<int, array<string, mixed>>|array{emails: array<int, array<string, mixed>>} $emails
     */
    public function sendBatch(array $emails): Result
    {
        $body = array_key_exists('emails', $emails) ? $emails : ['emails' => $emails];
        foreach ($body['emails'] ?? [] as $email) {
            if (is_array($email)) {
                Attachment::validate($email['attachments'] ?? null);
            }
        }

        return $this->http->post('/v1/send/batch', $body);
    }

    /**
     * Backward-compatible alias for sendBatch().
     *
     * @param array<int, array<string, mixed>>|array{emails: array<int, array<string, mixed>>} $emails
     */
    public function batch(array $emails): Result
    {
        return $this->sendBatch($emails);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Result
    {
        return $this->http->get('/v1/emails', $params);
    }

    public function get(string $id): Result
    {
        return $this->http->get('/v1/emails/' . $this->encode($id));
    }

    public function listEvents(string $id): Result
    {
        return $this->http->get('/v1/emails/' . $this->encode($id) . '/events');
    }

    /**
     * Backward-compatible alias for listEvents().
     */
    public function events(string $id): Result
    {
        return $this->listEvents($id);
    }
}
