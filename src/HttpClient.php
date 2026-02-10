<?php

declare(strict_types=1);

namespace Postscale;

use Postscale\Exceptions\ApiException;
use Postscale\Exceptions\AuthenticationException;
use Postscale\Exceptions\PostscaleException;
use Postscale\Exceptions\RateLimitException;

/**
 * cURL-based HTTP client with automatic retries and exponential backoff.
 */
class HttpClient
{
    private const SDK_VERSION = '1.0.0';

    /**
     * HTTP status codes that are eligible for automatic retry.
     */
    private const RETRYABLE_STATUS_CODES = [408, 429, 500, 502, 503, 504];

    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    private int $retries;
    private bool $debug;

    public function __construct(
        string $apiKey,
        string $baseUrl,
        int $timeout,
        int $retries,
        bool $debug,
    ) {
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
        $this->retries = $retries;
        $this->debug = $debug;
    }

    /**
     * Send a GET request.
     *
     * @param string               $path        The API endpoint path.
     * @param array<string, mixed> $queryParams Query string parameters.
     */
    public function get(string $path, array $queryParams = []): Response
    {
        return $this->request('GET', $path, queryParams: $queryParams);
    }

    /**
     * Send a POST request.
     *
     * @param string               $path The API endpoint path.
     * @param array<string, mixed> $body The request body.
     */
    public function post(string $path, array $body = []): Response
    {
        return $this->request('POST', $path, body: $body);
    }

    /**
     * Send a PUT request.
     *
     * @param string               $path The API endpoint path.
     * @param array<string, mixed> $body The request body.
     */
    public function put(string $path, array $body = []): Response
    {
        return $this->request('PUT', $path, body: $body);
    }

    /**
     * Send a PATCH request.
     *
     * @param string               $path The API endpoint path.
     * @param array<string, mixed> $body The request body.
     */
    public function patch(string $path, array $body = []): Response
    {
        return $this->request('PATCH', $path, body: $body);
    }

    /**
     * Send a DELETE request.
     *
     * @param string $path The API endpoint path.
     */
    public function delete(string $path): Response
    {
        return $this->request('DELETE', $path);
    }

    /**
     * Execute an HTTP request with automatic retries.
     *
     * @param string               $path        The API endpoint path.
     * @param array<string, mixed> $body        The request body (for POST/PUT/PATCH).
     * @param array<string, mixed> $queryParams Query string parameters.
     *
     * @throws AuthenticationException When the API key is invalid or missing.
     * @throws RateLimitException      When the rate limit is exceeded.
     * @throws ApiException            When the API returns an error response.
     * @throws PostscaleException      When a network or cURL error occurs.
     */
    private function request(
        string $method,
        string $path,
        array $body = [],
        array $queryParams = [],
    ): Response {
        $url = $this->buildUrl($path, $queryParams);
        $lastException = null;

        for ($attempt = 0; $attempt <= $this->retries; $attempt++) {
            if ($attempt > 0) {
                $this->sleep($this->calculateBackoff($attempt));
            }

            try {
                return $this->executeRequest($method, $url, $body);
            } catch (RateLimitException $e) {
                $lastException = $e;
                if ($e->getRetryAfter() !== null) {
                    $this->sleep($e->getRetryAfter());
                }
                continue;
            } catch (ApiException $e) {
                $lastException = $e;
                if (in_array($e->getHttpStatus(), self::RETRYABLE_STATUS_CODES, true)) {
                    continue;
                }
                throw $e;
            } catch (PostscaleException $e) {
                $lastException = $e;
                continue;
            }
        }

        throw $lastException ?? new PostscaleException('Request failed after all retry attempts.');
    }

    /**
     * Execute a single HTTP request via cURL.
     */
    private function executeRequest(string $method, string $url, array $body = []): Response
    {
        $ch = curl_init();

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: postscale-php/' . self::SDK_VERSION,
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => $method,
        ]);

        if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && !empty($body)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }

        $headerLines = [];
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $header) use (&$headerLines) {
            $len = strlen($header);
            $parts = explode(':', $header, 2);
            if (count($parts) === 2) {
                $headerLines[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return $len;
        });

        if ($this->debug) {
            curl_setopt($ch, CURLOPT_VERBOSE, true);
        }

        $responseBody = curl_exec($ch);
        $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);

        curl_close($ch);

        if ($curlErrno !== 0) {
            throw new PostscaleException(
                "cURL error ({$curlErrno}): {$curlError}",
                'curl_error',
            );
        }

        $data = [];
        if (is_string($responseBody) && $responseBody !== '') {
            $decoded = json_decode($responseBody, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        if ($httpStatus >= 400) {
            $this->handleErrorResponse($httpStatus, $data, $responseBody, $headerLines);
        }

        return new Response($data, $httpStatus);
    }

    /**
     * Parse an error response and throw the appropriate exception.
     *
     * @param int                  $httpStatus   The HTTP status code.
     * @param array<string, mixed> $data         The decoded response body.
     * @param string|bool          $responseBody The raw response body.
     * @param array<string, string> $headers     The response headers.
     *
     * @throws AuthenticationException
     * @throws RateLimitException
     * @throws ApiException
     */
    private function handleErrorResponse(int $httpStatus, array $data, string|bool $responseBody, array $headers): void
    {
        $rawBody = is_string($responseBody) ? $responseBody : null;
        $errorMessage = $data['error']['message'] ?? "API request failed with status {$httpStatus}.";
        $errorCode = $data['error']['code'] ?? null;

        if ($httpStatus === 401) {
            throw new AuthenticationException(
                $errorMessage,
                $errorCode,
                $rawBody,
            );
        }

        if ($httpStatus === 429) {
            $retryAfter = isset($headers['retry-after']) ? (int) $headers['retry-after'] : null;
            throw new RateLimitException(
                $errorMessage,
                $errorCode,
                $retryAfter,
                $rawBody,
            );
        }

        throw new ApiException(
            $errorMessage,
            $errorCode,
            $httpStatus,
            $rawBody,
        );
    }

    /**
     * Build the full URL for a request.
     *
     * @param string               $path        The endpoint path.
     * @param array<string, mixed> $queryParams Query string parameters.
     */
    private function buildUrl(string $path, array $queryParams = []): string
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');

        $filteredParams = array_filter($queryParams, fn ($v) => $v !== null && $v !== '');

        if (!empty($filteredParams)) {
            $url .= '?' . http_build_query($filteredParams);
        }

        return $url;
    }

    /**
     * Calculate exponential backoff delay in seconds.
     */
    private function calculateBackoff(int $attempt): int
    {
        $delay = (int) min(2 ** ($attempt - 1), 30);
        $jitter = rand(0, (int) ($delay * 0.5 * 1000)) / 1000;

        return (int) ceil($delay + $jitter);
    }

    /**
     * Sleep for the specified number of seconds. Extracted for testability.
     */
    protected function sleep(int $seconds): void
    {
        sleep($seconds);
    }
}
