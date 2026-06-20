<?php

declare(strict_types=1);

namespace Postscale;

use Postscale\Exceptions\ValidationException;

/**
 * Helpers for Postscale send attachments.
 */
class Attachment
{
    public const MAX_ATTACHMENTS_PER_EMAIL = 10;
    public const MAX_ATTACHMENT_BYTES = 25 * 1024 * 1024;
    public const MAX_TOTAL_ATTACHMENT_BYTES = 50 * 1024 * 1024;

    /**
     * @return array{filename: string, content: string, content_type: string}
     */
    public static function fromFile(string $path, string $contentType = 'application/octet-stream'): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ValidationException("Attachment file is not readable: {$path}", 'attachment_file_not_readable');
        }

        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new ValidationException("Failed to read attachment file: {$path}", 'attachment_file_read_failed');
        }

        return self::fromBytes(basename($path), $bytes, $contentType);
    }

    /**
     * @return array{filename: string, content: string, content_type: string}
     */
    public static function fromBytes(
        string $filename,
        string $bytes,
        string $contentType = 'application/octet-stream',
    ): array {
        return [
            'filename' => $filename,
            'content' => base64_encode($bytes),
            'content_type' => $contentType,
        ];
    }

    public static function validate(mixed $attachments): void
    {
        if ($attachments === null || $attachments === []) {
            return;
        }

        if (!is_array($attachments)) {
            throw new ValidationException('attachments must be an array.', 'invalid_attachments');
        }

        if (count($attachments) > self::MAX_ATTACHMENTS_PER_EMAIL) {
            throw new ValidationException(
                'Postscale supports at most 10 attachments per email.',
                'too_many_attachments',
            );
        }

        $totalBytes = 0;
        foreach ($attachments as $index => $attachment) {
            if (!is_array($attachment)) {
                throw new ValidationException("attachments[{$index}] must be an array.", 'invalid_attachment');
            }

            $filename = $attachment['filename'] ?? null;
            $content = $attachment['content'] ?? null;

            if (!is_string($filename) || $filename === '') {
                throw new ValidationException("attachments[{$index}].filename is required.", 'missing_attachment_filename');
            }

            if (!is_string($content) || $content === '') {
                throw new ValidationException("attachments[{$index}].content is required.", 'missing_attachment_content');
            }

            $bytes = self::decodedBytes($content, (string) $index);
            if ($bytes > self::MAX_ATTACHMENT_BYTES) {
                throw new ValidationException(
                    "attachments[{$index}] exceeds the 25 MB per-attachment limit.",
                    'attachment_too_large',
                );
            }

            $totalBytes += $bytes;
        }

        if ($totalBytes > self::MAX_TOTAL_ATTACHMENT_BYTES) {
            throw new ValidationException(
                'Attachments exceed the 50 MB total message limit.',
                'attachments_too_large',
            );
        }
    }

    private static function decodedBytes(string $content, string $index): int
    {
        $base64 = str_contains($content, ',') ? substr($content, (int) strpos($content, ',') + 1) : $content;
        $decoded = base64_decode(preg_replace('/\s+/', '', $base64) ?? '', true);

        if ($decoded === false) {
            throw new ValidationException("attachments[{$index}].content must be valid base64.", 'invalid_attachment_content');
        }

        return strlen($decoded);
    }
}
