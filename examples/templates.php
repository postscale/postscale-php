<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Postscale\Postscale;

$postscale = Postscale::client();

$result = $postscale->emails->send([
    'from' => 'hello@example.com',
    'to' => ['user@example.com'],
    'subject' => 'Welcome',
    'template_id' => 'tpl_welcome',
    'variables' => [
        'name' => 'Ada',
    ],
]);

if ($result->error !== null) {
    throw new RuntimeException($result->error->message);
}
