<?php

declare(strict_types=1);

namespace Postscale\Exceptions;

use Exception;

/**
 * Base exception for all Postscale SDK errors.
 */
class PostscaleException extends Exception
{
    /**
     * The error code returned by the API, if any.
     */
    protected ?string $errorCode;

    public function __construct(string $message = '', ?string $errorCode = null, int $code = 0, ?\Throwable $previous = null)
    {
        $this->errorCode = $errorCode;
        parent::__construct($message, $code, $previous);
    }

    /**
     * Get the API error code.
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }
}
