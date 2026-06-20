<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Postscale\Postscale;

$postscale = Postscale::client();

$result = $postscale->emails->send([
    'from' => 'hello@example.com',
    'to' => ['user@example.com'],
    'subject' => 'Welcome to Postscale',
    'html_body' => '<strong>It works.</strong>',
]);

if ($result->error !== null) {
    throw new RuntimeException($result->error->code . ': ' . $result->error->message);
}

echo $result->data['message_id'] . PHP_EOL;
