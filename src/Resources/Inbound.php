<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for managing inbound emails.
 */
class Inbound extends Resource
{
    /**
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Result
    {
        return $this->http->get('/v1/inbound-emails', $params);
    }

    public function get(string $id): Result
    {
        return $this->http->get('/v1/inbound-emails/' . $this->encode($id));
    }

    public function downloadAttachment(string $emailId, string $attachmentId): Result
    {
        return $this->http->get(
            '/v1/inbound-emails/' . $this->encode($emailId) . '/attachments/' . $this->encode($attachmentId) . '/download',
            parseAs: 'bytes',
        );
    }
}
