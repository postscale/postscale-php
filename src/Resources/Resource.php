<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\HttpClient;

abstract class Resource
{
    public function __construct(protected readonly HttpClient $http)
    {
    }

    protected function encode(string $value): string
    {
        return rawurlencode($value);
    }
}
