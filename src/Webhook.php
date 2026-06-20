<?php

declare(strict_types=1);

namespace Postscale;

/**
 * Utility class for verifying Postscale webhook signatures.
 */
class Webhook
{
    public const DEFAULT_TOLERANCE_SECONDS = 300;

    /**
     * @param string|array<int, string> $secrets
     */
    public static function verifySignature(
        string $body,
        ?string $header,
        string|array $secrets,
        ?int $now = null,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
    ): WebhookVerificationResult {
        $candidates = array_values(array_filter(
            is_array($secrets) ? $secrets : [$secrets],
            static fn (mixed $secret): bool => is_string($secret) && $secret !== '',
        ));

        if ($candidates === []) {
            return self::invalid('missing_secret', 'At least one webhook secret is required.');
        }

        $parsed = self::parseSignatureHeader($header);
        if ($parsed instanceof WebhookVerificationResult) {
            return $parsed;
        }

        [$timestamp, $signatures] = $parsed;
        $current = $now ?? time();

        if (abs($current - $timestamp) > $toleranceSeconds) {
            return self::invalid(
                'timestamp_outside_tolerance',
                'Webhook signature timestamp is outside the allowed tolerance.',
                $timestamp,
            );
        }

        $signedPayload = $timestamp . '.' . $body;
        foreach ($candidates as $secret) {
            $expected = hash_hmac('sha256', $signedPayload, $secret);
            foreach ($signatures as $signature) {
                if (hash_equals($expected, $signature)) {
                    return new WebhookVerificationResult(valid: true, timestamp: $timestamp);
                }
            }
        }

        return self::invalid('signature_mismatch', 'Webhook signature does not match.', $timestamp);
    }

    /**
     * Backward-compatible alias for verifySignature().
     *
     * @param string|array<int, string> $secrets
     */
    public static function verify(
        string $body,
        ?string $header,
        string|array $secrets,
        ?int $now = null,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
    ): WebhookVerificationResult {
        return self::verifySignature($body, $header, $secrets, $now, $toleranceSeconds);
    }

    public static function signBody(string $body, string $secret, ?int $timestamp = null): string
    {
        $seconds = $timestamp ?? time();
        $signature = hash_hmac('sha256', $seconds . '.' . $body, $secret);

        return "t={$seconds},v1={$signature}";
    }

    /**
     * @return array{0: int, 1: list<string>}|WebhookVerificationResult
     */
    private static function parseSignatureHeader(?string $header): array|WebhookVerificationResult
    {
        if ($header === null || trim($header) === '') {
            return self::invalid('malformed_header', 'Webhook signature header is empty.');
        }

        $timestampRaw = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($key === null || $key === '' || $value === null || $value === '') {
                return self::invalid('malformed_header', 'Webhook signature header is malformed.');
            }

            if ($key === 't') {
                if ($timestampRaw !== null) {
                    return self::invalid('malformed_header', 'Webhook signature header has multiple timestamps.');
                }
                $timestampRaw = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestampRaw === null) {
            return self::invalid('missing_timestamp', 'Webhook signature header is missing t=.');
        }

        if ($signatures === []) {
            return self::invalid('missing_signature', 'Webhook signature header is missing v1=.');
        }

        if (!ctype_digit($timestampRaw)) {
            return self::invalid('malformed_header', 'Webhook signature timestamp is malformed.');
        }

        return [(int) $timestampRaw, $signatures];
    }

    private static function invalid(string $code, string $message, ?int $timestamp = null): WebhookVerificationResult
    {
        return new WebhookVerificationResult(
            valid: false,
            code: $code,
            message: $message,
            timestamp: $timestamp,
        );
    }
}
