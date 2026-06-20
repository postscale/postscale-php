<?php

declare(strict_types=1);

namespace Postscale;

/**
 * Structured API error returned inside Result objects.
 */
class ApiError
{
    public function __construct(
        public readonly string $message,
        public readonly string $code = 'api_error',
        public readonly ?int $statusCode = null,
        public readonly ?string $requestId = null,
        public readonly mixed $body = null,
        public readonly ?string $rawBody = null,
        public readonly ?Headers $headers = null,
    ) {
    }

    public function __toString(): string
    {
        $status = $this->statusCode === null ? 'application' : (string) $this->statusCode;

        return "postscale: {$status} {$this->code}: {$this->message}";
    }
}
