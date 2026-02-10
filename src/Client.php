<?php

declare(strict_types=1);

namespace Postscale;

use Postscale\Exceptions\PostscaleException;
use Postscale\Resources\Aliases;
use Postscale\Resources\ApiKeys;
use Postscale\Resources\Dkim;
use Postscale\Resources\Domains;
use Postscale\Resources\Emails;
use Postscale\Resources\Inbound;
use Postscale\Resources\Stats;
use Postscale\Resources\Suppressions;
use Postscale\Resources\Templates;
use Postscale\Resources\Warming;
use Postscale\Resources\Webhooks;

/**
 * Postscale API client.
 *
 * Provides access to all Postscale API resources through service properties.
 *
 * Usage:
 *
 *     $client = new \Postscale\Client('ps_live_your_api_key');
 *
 *     $result = $client->emails->send([
 *         'from'    => 'hello@yourapp.com',
 *         'to'      => 'user@example.com',
 *         'subject' => 'Welcome!',
 *         'html'    => '<h1>Hello World</h1>',
 *     ]);
 *
 *     echo "Email sent: " . $result->message_id;
 */
class Client
{
    private const SDK_VERSION = '1.0.0';

    private const DEFAULT_BASE_URL = 'https://api.postscale.io';
    private const DEFAULT_TIMEOUT = 30;
    private const DEFAULT_RETRIES = 3;
    private const DEFAULT_DEBUG = false;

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
     * API Keys resource for managing API keys.
     */
    public readonly ApiKeys $apiKeys;

    /**
     * Create a new Postscale client.
     *
     * @param string               $apiKey  Your Postscale API key (starts with ps_live_ or ps_test_).
     * @param array<string, mixed> $options Configuration options:
     *                                      - baseUrl (string): API base URL. Default: https://api.postscale.io
     *                                      - timeout (int): Request timeout in seconds. Default: 30
     *                                      - retries (int): Max retry attempts. Default: 3
     *                                      - debug (bool): Enable debug output. Default: false
     *
     * @throws PostscaleException If the API key is empty.
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (trim($apiKey) === '') {
            throw new PostscaleException(
                'An API key is required. Get your key at https://app.postscale.io/settings/api-keys',
            );
        }

        $baseUrl = $options['baseUrl'] ?? self::DEFAULT_BASE_URL;
        $timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
        $retries = $options['retries'] ?? self::DEFAULT_RETRIES;
        $debug = $options['debug'] ?? self::DEFAULT_DEBUG;

        $this->http = new HttpClient(
            apiKey: $apiKey,
            baseUrl: $baseUrl,
            timeout: $timeout,
            retries: $retries,
            debug: $debug,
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
        $this->apiKeys = new ApiKeys($this->http);
    }

    /**
     * Get the SDK version.
     */
    public static function version(): string
    {
        return self::SDK_VERSION;
    }
}
