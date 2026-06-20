<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for managing sending domains.
 */
class Domains extends Resource
{
    /**
     * @param array<string, mixed> $params
     */
    public function create(array $params): Result
    {
        return $this->http->post('/v1/domains', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Result
    {
        return $this->http->get('/v1/domains', $params);
    }

    public function get(string $id): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($id));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function update(string $id, array $params): Result
    {
        return $this->http->put('/v1/domains/' . $this->encode($id), $params);
    }

    public function delete(string $id): Result
    {
        return $this->http->delete('/v1/domains/' . $this->encode($id));
    }

    public function verify(string $id): Result
    {
        return $this->http->post('/v1/domains/' . $this->encode($id) . '/verify');
    }

    public function dns(string $id): Result
    {
        return $this->http->get('/v1/domains/' . $this->encode($id) . '/dns');
    }
}
