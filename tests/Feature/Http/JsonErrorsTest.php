<?php

it('answers API errors as JSON without an Accept header', function (string $method, string $uri, int $status, array $keys) {
    $response = $this->call($method, $uri, server: ['HTTP_ACCEPT' => 'text/html'])
        ->assertStatus($status)
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonMissingPath('success');

    expect($response->json())->toHaveKeys($keys);
})->with([
    'a guest among the applicants' => ['GET', '/api/user/auth/me', 401, ['message']],
    'a guest among the staff' => ['GET', '/api/admin/applications', 401, ['message']],
    'an invalid form' => ['POST', '/api/user/auth/login', 422, ['message', 'errors']],
    'an unknown route' => ['GET', '/api/nothing', 404, ['message']],
]);
