<?php

declare(strict_types=1);

namespace Postscale;

/**
 * Wraps API response data and provides property-style access.
 *
 * Allows accessing response fields as properties:
 *
 *     $response = new Response(['message_id' => 'msg_123', 'status' => 'queued']);
 *     echo $response->message_id; // 'msg_123'
 *     echo $response->status;     // 'queued'
 */
class Response
{
    /**
     * The decoded response data.
     *
     * @var array<string, mixed>
     */
    protected array $data;

    /**
     * The HTTP status code of the response.
     */
    protected int $statusCode;

    /**
     * @param array<string, mixed> $data       The decoded response body.
     * @param int                  $statusCode The HTTP status code.
     */
    public function __construct(array $data, int $statusCode = 200)
    {
        $this->data = $data;
        $this->statusCode = $statusCode;
    }

    /**
     * Access a response field as a property.
     *
     * Nested arrays are returned as Response objects for chained access.
     */
    public function __get(string $name): mixed
    {
        if (!array_key_exists($name, $this->data)) {
            return null;
        }

        $value = $this->data[$name];

        if (is_array($value) && !array_is_list($value)) {
            return new self($value, $this->statusCode);
        }

        return $value;
    }

    /**
     * Check if a response field exists.
     */
    public function __isset(string $name): bool
    {
        return array_key_exists($name, $this->data);
    }

    /**
     * Get the HTTP status code.
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get the response data as an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Get the response data as a JSON string.
     */
    public function toJson(int $flags = 0): string
    {
        return json_encode($this->data, $flags | JSON_THROW_ON_ERROR);
    }

    /**
     * String representation of the response.
     */
    public function __toString(): string
    {
        return $this->toJson(JSON_PRETTY_PRINT);
    }
}
