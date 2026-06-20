<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Postscale\Attachment;
use Postscale\Postscale;

$postscale = Postscale::client();

$result = $postscale->emails->send([
    'from' => 'billing@example.com',
    'to' => ['customer@example.com'],
    'subject' => 'Invoice',
    'text_body' => 'Attached.',
    'attachments' => [
        Attachment::fromBytes('invoice.txt', 'Invoice contents', 'text/plain'),
    ],
]);

if ($result->error !== null) {
    throw new RuntimeException($result->error->message);
}
