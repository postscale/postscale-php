<?php

declare(strict_types=1);

namespace Postscale;

use Postscale\Exceptions\PostscaleException;

/**
 * Utility class for verifying Postscale webhook signatures.
 *
 * Postscale signs webhook payloads using HMAC-SHA256. Use this class to verify
 * that incoming webhook requests are authentic.
 *
 * Usage:
 *
 *     $payload   = file_get_contents('php://input');
 *     $signature = $_SERVER['HTTP_X_POSTSCALE_SIGNATURE'] ?? '';
 *     $secret    = 'whsec_your_webhook_secret';
 *
 *     if (Postscale\Webhook::verify($payload, $signature, $secret)) {
 *         // Process the webhook
 *     }
 */
class Webhook
{
    /**
     * The default tolerance for timestamp verification, in seconds (5 minutes).
     */
    private const DEFAULT_TOLERANCE = 300;

    /**
     * Verify a webhook signature.
     *
     * @param string $payload   The raw request body.
     * @param string $signature The value of the X-Postscale-Signature header.
     * @param string $secret    Your webhook signing secret.
     *
     * @return bool True if the signature is valid.
     */
    public static function verify(string $payload, string $signature, string $secret): bool
    {
        if ($payload === '' || $signature === '' || $secret === '') {
            return false;
        }

        $parts = self::parseSignature($signature);

        if ($parts === null) {
            return false;
        }

        [$timestamp, $hash] = $parts;

        // Verify the timestamp is within tolerance.
        if (abs(time() - $timestamp) > self::DEFAULT_TOLERANCE) {
            return false;
        }

        $expected = self::computeSignature($payload, $secret, $timestamp);

        return hash_equals($expected, $hash);
    }

    /**
     * Construct a webhook event from a verified payload.
     *
     * @param string $payload   The raw request body.
     * @param string $signature The value of the X-Postscale-Signature header.
     * @param string $secret    Your webhook signing secret.
     *
     * @return Response The parsed webhook event data.
     *
     * @throws PostscaleException If signature verification fails.
     */
    public static function constructEvent(string $payload, string $signature, string $secret): Response
    {
        if (!self::verify($payload, $signature, $secret)) {
            throw new PostscaleException(
                'Webhook signature verification failed. Ensure the payload, signature, and secret are correct.',
                'webhook_signature_invalid',
            );
        }

        $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);

        return new Response(is_array($data) ? $data : []);
    }

    /**
     * Compute the expected HMAC-SHA256 signature.
     *
     * @param string $payload   The raw request body.
     * @param string $secret    The webhook signing secret.
     * @param int    $timestamp The Unix timestamp from the signature header.
     */
    public static function computeSignature(string $payload, string $secret, int $timestamp): string
    {
        $signedPayload = $timestamp . '.' . $payload;

        return hash_hmac('sha256', $signedPayload, $secret);
    }

    /**
     * Parse the signature header into timestamp and hash components.
     *
     * Expected format: "t=<timestamp>,v1=<hash>"
     *
     * @return array{int, string}|null Returns [timestamp, hash] or null on failure.
     */
    private static function parseSignature(string $signature): ?array
    {
        $timestamp = null;
        $hash = null;

        $parts = explode(',', $signature);
        foreach ($parts as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }

            [$key, $value] = $pair;

            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $hash = $value;
            }
        }

        if ($timestamp === null || $hash === null || $timestamp <= 0 || $hash === '') {
            return null;
        }

        return [$timestamp, $hash];
    }
}
