<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;
use Postscale\Webhook;
use Postscale\WebhookVerificationResult;

/**
 * Resource for managing webhook endpoints.
 */
class Webhooks extends Resource
{
    /**
     * @param array<string, mixed> $params
     */
    public function create(array $params): Result
    {
        return $this->http->post('/v1/webhooks', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Result
    {
        return $this->http->get('/v1/webhooks', $params);
    }

    public function delete(string $id): Result
    {
        return $this->http->delete('/v1/webhooks/' . $this->encode($id));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function deliveries(array $params = []): Result
    {
        return $this->http->get('/v1/webhook-deliveries', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function endpointDeliveries(string $id, array $params = []): Result
    {
        return $this->http->get('/v1/webhooks/' . $this->encode($id) . '/deliveries', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function rotateSecret(string $id, array $params = []): Result
    {
        return $this->http->post('/v1/webhooks/' . $this->encode($id) . '/rotate', $params);
    }

    /**
     * @param string|array<int, string> $secrets
     */
    public function verifySignature(
        string $body,
        ?string $header,
        string|array $secrets,
        ?int $now = null,
        int $toleranceSeconds = Webhook::DEFAULT_TOLERANCE_SECONDS,
    ): WebhookVerificationResult {
        return Webhook::verifySignature($body, $header, $secrets, $now, $toleranceSeconds);
    }
}
