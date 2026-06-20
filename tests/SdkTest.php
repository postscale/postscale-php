<?php

declare(strict_types=1);

namespace Postscale\Tests;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Postscale\Attachment;
use Postscale\Client;
use Postscale\Exceptions\ValidationException;
use Postscale\Postscale;
use Postscale\Webhook;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class SdkTest extends TestCase
{
    public function testSendUsesPublicEndpointAndDoesNotRetry(): void
    {
        $transport = new QueueTransport(
            new Response(
                500,
                ['X-Request-ID' => 'req_123'],
                '{"error":{"code":"internal_error","message":"failed"}}',
            ),
        );

        $client = new Client('ps_test_key', [
            'base_url' => 'https://api.example.test',
            'transport' => $transport,
            'max_retries' => 3,
            'sleeper' => static function (float $seconds): void {
            },
        ]);

        $result = $client->emails->send([
            'from' => 'hello@example.com',
            'to' => ['user@example.com'],
            'subject' => 'Welcome',
            'html_body' => '<strong>Hello</strong>',
        ]);

        self::assertCount(1, $transport->requests);
        self::assertSame('/v1/send', $transport->requests[0]->getUri()->getPath());
        self::assertNotNull($result->error);
        self::assertSame('req_123', $result->error->requestId);
    }

    public function testIdempotentRequestsRetryAndHonorRetryAfter(): void
    {
        $sleeps = [];
        $transport = new QueueTransport(
            new Response(429, ['Retry-After' => '2'], '{"error":"rate_limit_exceeded"}'),
            new Response(200, [], '{"domains":[],"total":0}'),
        );

        $client = new Client('ps_test_key', [
            'base_url' => 'https://api.example.test',
            'transport' => $transport,
            'max_retries' => 2,
            'sleeper' => static function (float $seconds) use (&$sleeps): void {
                $sleeps[] = $seconds;
            },
        ]);

        $result = $client->domains->list(['limit' => 10]);

        self::assertNull($result->error);
        self::assertCount(2, $transport->requests);
        self::assertSame([2.0], $sleeps);
    }

    public function testApiKeysResourceIsNotExposed(): void
    {
        $client = new Client('ps_test_key', [
            'transport' => new QueueTransport(new Response(200, [], '{}')),
        ]);

        self::assertFalse(property_exists($client, 'apiKeys'));
    }

    public function testStaticFactoryCreatesClient(): void
    {
        $client = Postscale::client('ps_test_key', [
            'transport' => new QueueTransport(new Response(200, [], '{}')),
        ]);

        self::assertInstanceOf(Client::class, $client);
        self::assertSame(Client::version(), Postscale::version());
    }

    public function testAttachmentHelperAndLimits(): void
    {
        $attachment = Attachment::fromBytes('hello.txt', 'hello', 'text/plain');

        self::assertSame('hello.txt', $attachment['filename']);
        self::assertSame('aGVsbG8=', $attachment['content']);
        self::assertSame('text/plain', $attachment['content_type']);

        $attachments = array_fill(0, 11, $attachment);

        $this->expectException(ValidationException::class);
        Attachment::validate($attachments);
    }

    public function testWebhookVerificationSupportsRotation(): void
    {
        $timestamp = 1_700_000_000;
        $valid = Webhook::signBody('{"event":"email.delivered"}', 'previous_secret', $timestamp);
        $header = $valid . ',v1=' . str_repeat('0', 64);

        $result = Webhook::verifySignature(
            '{"event":"email.delivered"}',
            $header,
            ['current_secret', 'previous_secret'],
            $timestamp,
        );

        self::assertTrue($result->valid());
    }
}

final class QueueTransport implements ClientInterface
{
    /**
     * @var list<RequestInterface>
     */
    public array $requests = [];

    /**
     * @var list<ResponseInterface>
     */
    private array $responses;

    public function __construct(ResponseInterface ...$responses)
    {
        $this->responses = array_values($responses);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return array_shift($this->responses) ?? new Response(200, [], '{}');
    }
}
