<?php

declare(strict_types=1);

namespace Postscale\Exceptions;

/**
 * Exception thrown when the API rate limit is exceeded (429 responses).
 */
class RateLimitException extends ApiException
{
    /**
     * The number of seconds to wait before retrying, if provided by the API.
     */
    protected ?int $retryAfter;

    public function __construct(
        string $message = 'Rate limit exceeded.',
        ?string $errorCode = 'rate_limit_exceeded',
        ?int $retryAfter = null,
        ?string $responseBody = null,
        ?\Throwable $previous = null,
    ) {
        $this->retryAfter = $retryAfter;
        parent::__construct($message, $errorCode, 429, $responseBody, $previous);
    }

    /**
     * Get the number of seconds to wait before retrying.
     */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
