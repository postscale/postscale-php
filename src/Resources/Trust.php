<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for public customer trust review requests.
 */
class Trust extends Resource
{
    public function getReviewRequest(): Result
    {
        return $this->http->get('/v1/trust/review-request');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function createReviewRequest(array $params): Result
    {
        return $this->http->post('/v1/trust/review-request', $params);
    }
}
