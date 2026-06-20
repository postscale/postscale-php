<?php

declare(strict_types=1);

namespace Postscale\Resources;

use Postscale\Result;

/**
 * Resource for managing the email suppression list.
 */
class Suppressions extends Resource
{
    /**
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): Result
    {
        return $this->http->get('/v1/suppressions', $params);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function add(array $params): Result
    {
        return $this->http->post('/v1/suppressions', $params);
    }

    public function check(string $email): Result
    {
        return $this->http->get('/v1/suppressions/check', ['email' => $email]);
    }

    public function remove(string $email): Result
    {
        return $this->http->delete('/v1/suppressions/' . $this->encode($email));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function importPreview(array $params): Result
    {
        return $this->http->post('/v1/imports/suppressions/preview', $params);
    }

    public function importJob(string $id): Result
    {
        return $this->http->get('/v1/imports/suppressions/jobs/' . $this->encode($id));
    }

    public function commitImport(string $id): Result
    {
        return $this->http->post('/v1/imports/suppressions/jobs/' . $this->encode($id) . '/commit');
    }
}
