<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for retrieving metered usage summaries.
 */
class Usage extends Resource
{
    public function summary(): Result
    {
        return $this->http->get('/v1/usage/summary');
    }
}
