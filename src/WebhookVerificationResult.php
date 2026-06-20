<?php

declare(strict_types=1);

namespace Postscale;

class WebhookVerificationResult
{
    public function __construct(
        public readonly bool $valid,
        public readonly ?string $code = null,
        public readonly ?string $message = null,
        public readonly ?int $timestamp = null,
    ) {
    }

    public function valid(): bool
    {
        return $this->valid;
    }
}
