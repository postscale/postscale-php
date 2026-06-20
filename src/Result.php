<?php

declare(strict_types=1);

namespace Postscale;

/**
 * Result returned by every API method.
 */
class Result
{
    public function __construct(
        public readonly mixed $data = null,
        public readonly ?ApiError $error = null,
        public readonly ?Headers $headers = null,
    ) {
    }

    public function ok(): bool
    {
        return $this->error === null;
    }

    public function failed(): bool
    {
        return $this->error !== null;
    }
}
