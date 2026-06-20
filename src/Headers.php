<?php

declare(strict_types=1);

namespace Postscale;

/**
 * Response headers with convenience accessors used by SDK results and errors.
 */
class Headers
{
    /**
     * @param array<string, list<string>> $headers
     */
    public function __construct(private readonly array $headers = [])
    {
    }

    /**
     * @param array<string, list<string>|string> $headers
     */
    public static function fromArray(array $headers): self
    {
        $normalized = [];
        foreach ($headers as $name => $values) {
            $normalized[strtolower((string) $name)] = array_values(
                array_map('strval', is_array($values) ? $values : [$values]),
            );
        }

        return new self($normalized);
    }

    public function get(string $name): ?string
    {
        $values = $this->headers[strtolower($name)] ?? null;

        return $values === null || $values === [] ? null : $values[0];
    }

    /**
     * @return array<string, list<string>>
     */
    public function all(): array
    {
        return $this->headers;
    }

    public function requestId(): ?string
    {
        return $this->get('X-Request-ID');
    }

    public function retryAfter(): ?string
    {
        return $this->get('Retry-After');
    }

    public function contentType(): ?string
    {
        return $this->get('Content-Type');
    }

    public function contentLength(): ?int
    {
        $value = $this->get('Content-Length');

        return $value !== null && ctype_digit($value) ? (int) $value : null;
    }
}
