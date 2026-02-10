<?php

declare(strict_types=1);

namespace Postscale\Exceptions;

/**
 * Exception thrown when the API returns an error response.
 */
class ApiException extends PostscaleException
{
    /**
     * The HTTP status code of the response.
     */
    protected int $httpStatus;

    /**
     * The raw response body.
     */
    protected ?string $responseBody;

    public function __construct(
        string $message = '',
        ?string $errorCode = null,
        int $httpStatus = 0,
        ?string $responseBody = null,
        ?\Throwable $previous = null,
    ) {
        $this->httpStatus = $httpStatus;
        $this->responseBody = $responseBody;
        parent::__construct($message, $errorCode, $httpStatus, $previous);
    }

    /**
     * Get the HTTP status code.
     */
    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * Get the raw response body.
     */
    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }
}
