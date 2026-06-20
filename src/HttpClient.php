<?php

declare(strict_types=1);

namespace Postscale;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use Postscale\Exceptions\PostscaleException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * HTTP client shared by all Postscale resource clients.
 */
class HttpClient
{
    private const SDK_VERSION = '1.0.0';
    private const IDEMPOTENT_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    private ?ClientInterface $defaultTransport = null;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = Client::DEFAULT_BASE_URL,
        private readonly float $timeout = Client::DEFAULT_TIMEOUT,
        private readonly int $maxRetries = Client::DEFAULT_MAX_RETRIES,
        private readonly array $headers = [],
        private readonly ?ClientInterface $transport = null,
        private readonly mixed $sleeper = null,
    ) {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function get(string $path, array $params = [], string $parseAs = 'json'): Result
    {
        return $this->request('GET', $path, query: $params, parseAs: $parseAs);
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public function post(string $path, ?array $body = null): Result
    {
        return $this->request('POST', $path, body: $body);
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public function put(string $path, ?array $body = null): Result
    {
        return $this->request('PUT', $path, body: $body);
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public function patch(string $path, ?array $body = null): Result
    {
        return $this->request('PATCH', $path, body: $body);
    }

    public function delete(string $path): Result
    {
        return $this->request('DELETE', $path);
    }

    /**
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $body
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        string $parseAs = 'json',
    ): Result {
        $method = strtoupper($method);
        $attempts = $this->maxAttempts($method);
        $lastError = null;

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            try {
                $response = $this->client()->sendRequest(
                    new Request(
                        $method,
                        $this->url($path, $query),
                        $this->requestHeaders($body !== null),
                        $body === null ? null : $this->encodeJson($body),
                    ),
                );
            } catch (ClientExceptionInterface|GuzzleException $e) {
                $lastError = new ApiError(
                    message: $e->getMessage(),
                    code: 'application_error',
                    statusCode: null,
                );

                if ($attempt + 1 < $attempts) {
                    $this->sleep($this->backoff($attempt));
                    continue;
                }

                return new Result(error: $lastError, headers: new Headers());
            }

            $headers = Headers::fromArray($response->getHeaders());
            $status = $response->getStatusCode();

            if ($status >= 200 && $status < 300) {
                return new Result(
                    data: $this->parseSuccess($response, $parseAs),
                    error: null,
                    headers: $headers,
                );
            }

            [$bodyData, $rawBody] = $this->parseErrorBody($response);
            $error = $this->apiError($status, $bodyData, $rawBody, $headers);
            $lastError = $error;

            if ($this->shouldRetry($method, $status, $attempt, $attempts)) {
                $this->sleep($this->retryDelay($response, $bodyData, $attempt));
                continue;
            }

            return new Result(data: null, error: $error, headers: $headers);
        }

        return new Result(
            error: $lastError ?? new ApiError(
                message: 'Postscale API request failed after all retry attempts.',
                code: 'application_error',
                statusCode: null,
            ),
            headers: new Headers(),
        );
    }

    private function client(): ClientInterface
    {
        if ($this->transport !== null) {
            return $this->transport;
        }

        if ($this->defaultTransport === null) {
            $this->defaultTransport = new GuzzleClient([
                'http_errors' => false,
                'timeout' => $this->timeout,
            ]);
        }

        return $this->defaultTransport;
    }

    /**
     * @param array<string, mixed> $query
     */
    private function url(string $path, array $query = []): string
    {
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
        $queryString = $this->buildQuery($query);

        return $queryString === '' ? $url : $url . '?' . $queryString;
    }

    /**
     * @param array<string, mixed> $query
     */
    private function buildQuery(array $query): string
    {
        $pairs = [];
        foreach ($query as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    if ($item !== null && $item !== '') {
                        $pairs[] = [(string) $key, (string) $item];
                    }
                }
                continue;
            }

            $pairs[] = [(string) $key, (string) $value];
        }

        return implode('&', array_map(
            static fn (array $pair): string => rawurlencode($pair[0]) . '=' . rawurlencode($pair[1]),
            $pairs,
        ));
    }

    /**
     * @return array<string, string>
     */
    private function requestHeaders(bool $hasJsonBody): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->apiKey,
            'User-Agent' => 'postscale-php/' . self::SDK_VERSION,
            ...$this->headers,
        ];

        if ($hasJsonBody) {
            $headers['Content-Type'] = 'application/json';
        }

        return $headers;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function encodeJson(array $body): string
    {
        try {
            return json_encode($body, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new PostscaleException('Failed to encode Postscale request JSON.', 'json_encode_failed', 0, $e);
        }
    }

    private function parseSuccess(ResponseInterface $response, string $parseAs): mixed
    {
        if ($parseAs === 'raw' || $parseAs === 'bytes') {
            return (string) $response->getBody();
        }

        if ($parseAs === 'text') {
            return (string) $response->getBody();
        }

        if ($parseAs === 'void' || $response->getStatusCode() === 204) {
            return null;
        }

        $body = (string) $response->getBody();
        if ($body === '') {
            return null;
        }

        try {
            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $body;
        }
    }

    /**
     * @return array{0: mixed, 1: string}
     */
    private function parseErrorBody(ResponseInterface $response): array
    {
        $rawBody = (string) $response->getBody();
        if ($rawBody === '') {
            return [null, $rawBody];
        }

        try {
            return [json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR), $rawBody];
        } catch (\JsonException) {
            return [$rawBody, $rawBody];
        }
    }

    private function apiError(int $status, mixed $body, string $rawBody, Headers $headers): ApiError
    {
        [$code, $message] = $this->parseErrorEnvelope($body);

        return new ApiError(
            message: $message ?? "Postscale API request failed with status {$status}.",
            code: $code ?? $this->defaultErrorCode($status),
            statusCode: $status,
            requestId: $headers->requestId(),
            body: $body,
            rawBody: $rawBody,
            headers: $headers,
        );
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function parseErrorEnvelope(mixed $body): array
    {
        if (is_string($body)) {
            return [null, $body];
        }

        if (!is_array($body)) {
            return [null, null];
        }

        $error = $body['error'] ?? null;
        if (is_array($error)) {
            return [
                isset($error['code']) && is_string($error['code']) ? $error['code'] : null,
                isset($error['message']) && is_string($error['message']) ? $error['message'] : null,
            ];
        }

        if (is_string($error)) {
            $message = $body['message'] ?? $error;

            return [$error, is_string($message) ? $message : $error];
        }

        return [
            isset($body['code']) && is_string($body['code']) ? $body['code'] : null,
            isset($body['message']) && is_string($body['message']) ? $body['message'] : null,
        ];
    }

    private function defaultErrorCode(int $status): string
    {
        return match (true) {
            $status === 401 => 'unauthorized',
            $status === 403 => 'forbidden',
            $status === 404 => 'not_found',
            $status === 409 => 'conflict',
            $status === 422 => 'unprocessable_entity',
            $status === 429 => 'rate_limit_exceeded',
            $status >= 500 => 'internal_error',
            default => 'api_error',
        };
    }

    private function maxAttempts(string $method): int
    {
        if (!in_array($method, self::IDEMPOTENT_METHODS, true)) {
            return 1;
        }

        return max(1, $this->maxRetries + 1);
    }

    private function shouldRetry(string $method, int $status, int $attempt, int $attempts): bool
    {
        return $attempt + 1 < $attempts
            && in_array($method, self::IDEMPOTENT_METHODS, true)
            && ($status === 429 || $status >= 500);
    }

    private function retryDelay(ResponseInterface $response, mixed $body, int $attempt): float
    {
        $retryAfter = $response->getHeaderLine('Retry-After');
        $parsedRetryAfter = $this->parseRetryAfter($retryAfter);
        if ($parsedRetryAfter !== null) {
            return $parsedRetryAfter;
        }

        if (is_array($body) && isset($body['retry_after_seconds']) && is_numeric($body['retry_after_seconds'])) {
            $seconds = (float) $body['retry_after_seconds'];
            if ($seconds > 0) {
                return $seconds;
            }
        }

        return $this->backoff($attempt);
    }

    private function parseRetryAfter(string $value): ?float
    {
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $seconds = (float) $value;

            return $seconds > 0 ? $seconds : null;
        }

        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return null;
        }

        return max(0.0, (float) ($timestamp - time()));
    }

    private function backoff(int $attempt): float
    {
        return min(0.25 * (2 ** $attempt), 5.0);
    }

    private function sleep(float $seconds): void
    {
        if (is_callable($this->sleeper)) {
            ($this->sleeper)($seconds);

            return;
        }

        usleep((int) round($seconds * 1_000_000));
    }
}
