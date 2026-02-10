<?php

declare(strict_types=1);

namespace Postscale\Exceptions;

/**
 * Exception thrown when authentication fails (401 responses).
 */
class AuthenticationException extends ApiException
{
    public function __construct(
        string $message = 'Invalid API key or unauthorized request.',
        ?string $errorCode = 'authentication_failed',
        ?string $responseBody = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $errorCode, 401, $responseBody, $previous);
    }
}
