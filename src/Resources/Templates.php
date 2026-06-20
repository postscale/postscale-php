<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for managing email templates.
 */
class Templates extends Resource
{
    /**
     * @param array<string, mixed> $params
     */
    public function create(array $params): Result
    {
        return $this->http->post('/v1/templates', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Result
    {
        return $this->http->get('/v1/templates', $params);
    }

    public function get(string $id): Result
    {
        return $this->http->get('/v1/templates/' . $this->encode($id));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function update(string $id, array $params): Result
    {
        return $this->http->put('/v1/templates/' . $this->encode($id), $params);
    }

    public function delete(string $id): Result
    {
        return $this->http->delete('/v1/templates/' . $this->encode($id));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function preview(string $id, array $params = []): Result
    {
        return $this->http->post('/v1/templates/' . $this->encode($id) . '/preview', $params);
    }
}
