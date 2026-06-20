<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Postscale\Webhook;

$rawBody = file_get_contents('php://input') ?: '';
$signature = $_SERVER['HTTP_X_POSTSCALE_SIGNATURE'] ?? null;

$result = Webhook::verifySignature(
    $rawBody,
    $signature,
    [getenv('POSTSCALE_WEBHOOK_SECRET') ?: '', getenv('POSTSCALE_PREVIOUS_WEBHOOK_SECRET') ?: ''],
);

if (!$result->valid()) {
    http_response_code(401);
    echo 'invalid';
    exit;
}

http_response_code(204);
