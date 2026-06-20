<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Postscale\Postscale;

$postscale = Postscale::client();

$result = $postscale->suppressions->check('user@example.com');

if ($result->error !== null) {
    throw new RuntimeException($result->error->message);
}

var_dump($result->data);
