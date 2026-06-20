<?php

declare(strict_types=1);

namespace Postscale;

use Postscale\Exceptions\ConfigurationException;
use Postscale\Resources\Aliases;
use Postscale\Resources\Dkim;
use Postscale\Resources\Domains;
use Postscale\Resources\Emails;
use Postscale\Resources\Inbound;
use Postscale\Resources\Stats;
use Postscale\Resources\Suppressions;
use Postscale\Resources\Templates;
use Postscale\Resources\Trust;
use Postscale\Resources\Usage;
use Postscale\Resources\Warming;
use Postscale\Resources\Webhooks;
use Psr\Http\Client\ClientInterface;

/**
 * Postscale API client.
 *
 * Provides access to public Postscale API resources through service properties.
 *
 * Usage:
 *
 *     $client = new \Postscale\Client();
 *
 *     $result = $client->emails->send([
 *         'from'    => 'hello@yourapp.com',
 *         'to'      => 'user@example.com',
 *         'subject' => 'Welcome!',
 *         'html_body' => '<h1>Hello World</h1>',
 *     ]);
 *
 *     echo "Email sent: " . $result->data['message_id'];
 */
class Client
{
    public const SDK_VERSION = '1.0.0';
    public const DEFAULT_BASE_URL = 'https://api.postscale.io';
    public const DEFAULT_TIMEOUT = 30.0;
    public const DEFAULT_MAX_RETRIES = 3;

    private HttpClient $http;

    /**
     * Emails resource for sending and managing emails.
     */
    public readonly Emails $emails;

    /**
     * Domains resource for managing sending domains.
     */
    public readonly Domains $domains;

    /**
     * DKIM resource for managing DKIM keys.
     */
    public readonly Dkim $dkim;

    /**
     * Aliases resource for managing email aliases.
     */
    public readonly Aliases $aliases;

    /**
     * Inbound resource for managing inbound emails.
     */
    public readonly Inbound $inbound;

    /**
     * Stats resource for retrieving domain statistics.
     */
    public readonly Stats $stats;

    /**
     * Warming resource for managing IP warming.
     */
    public readonly Warming $warming;

    /**
     * Suppressions resource for managing the suppression list.
     */
    public readonly Suppressions $suppressions;

    /**
     * Webhooks resource for managing webhook endpoints.
     */
    public readonly Webhooks $webhooks;

    /**
     * Templates resource for managing email templates.
     */
    public readonly Templates $templates;

    /**
     * Usage resource for retrieving metered usage summaries.
     */
    public readonly Usage $usage;

    /**
     * Trust resource for managing public trust review requests.
     */
    public readonly Trust $trust;

    /**
     * Create a new Postscale client.
     *
     * @param string|null          $apiKey  Your Postscale API key. Falls back to POSTSCALE_API_KEY.
     * @param array<string, mixed> $options Configuration options:
     *                                      - base_url/baseUrl (string): API base URL.
     *                                      - timeout (float): Request timeout in seconds.
     *                                      - max_retries/maxRetries/retries (int): Max idempotent retry attempts.
     *                                      - headers (array<string, string>): Default headers.
     *                                      - transport (ClientInterface): Custom PSR-18 HTTP client.
     *                                      - sleeper (callable): Test hook for retry sleeps.
     *
     * @throws ConfigurationException If no API key is available.
     */
    public function __construct(?string $apiKey = null, array $options = [])
    {
        $resolvedApiKey = $apiKey ?: getenv('POSTSCALE_API_KEY') ?: '';
        if (trim($resolvedApiKey) === '') {
            throw new ConfigurationException(
                'A Postscale API key is required. Pass it to new Client($apiKey) or set POSTSCALE_API_KEY.',
                'missing_api_key',
            );
        }

        $baseUrl = $options['base_url'] ?? $options['baseUrl'] ?? null;
        if ($baseUrl !== null && !is_string($baseUrl)) {
            throw new ConfigurationException('Client option "base_url" must be a string.', 'invalid_base_url');
        }

        if ($baseUrl === null || $baseUrl === '') {
            $envBaseUrl = getenv('POSTSCALE_BASE_URL');
            $baseUrl = is_string($envBaseUrl) && $envBaseUrl !== ''
                ? $envBaseUrl
                : self::DEFAULT_BASE_URL;
        }
        $timeout = (float) ($options['timeout'] ?? self::DEFAULT_TIMEOUT);
        $maxRetries = (int) ($options['max_retries'] ?? $options['maxRetries'] ?? $options['retries'] ?? self::DEFAULT_MAX_RETRIES);
        $headers = $options['headers'] ?? [];
        $transport = $options['transport'] ?? null;
        $sleeper = $options['sleeper'] ?? null;

        if (!is_array($headers)) {
            throw new ConfigurationException('Client option "headers" must be an array.', 'invalid_headers');
        }

        if ($transport !== null && !$transport instanceof ClientInterface) {
            throw new ConfigurationException('Client option "transport" must implement Psr\Http\Client\ClientInterface.', 'invalid_transport');
        }

        $this->http = new HttpClient(
            apiKey: $resolvedApiKey,
            baseUrl: (string) $baseUrl,
            timeout: $timeout,
            maxRetries: max(0, $maxRetries),
            headers: $headers,
            transport: $transport,
            sleeper: $sleeper,
        );

        $this->emails = new Emails($this->http);
        $this->domains = new Domains($this->http);
        $this->dkim = new Dkim($this->http);
        $this->aliases = new Aliases($this->http);
        $this->inbound = new Inbound($this->http);
        $this->stats = new Stats($this->http);
        $this->warming = new Warming($this->http);
        $this->suppressions = new Suppressions($this->http);
        $this->webhooks = new Webhooks($this->http);
        $this->templates = new Templates($this->http);
        $this->usage = new Usage($this->http);
        $this->trust = new Trust($this->http);
    }

    /**
     * Get the SDK version.
     */
    public static function version(): string
    {
        return self::SDK_VERSION;
    }
}
