<?php

/*
|--------------------------------------------------------------------------
| API-006 — docs/api/openapi.yaml is the contract of /api/v1
|--------------------------------------------------------------------------
|
| Every operation the specification documents is a route the console serves,
| and the answer to a request made exactly as documented is one the
| specification describes, field for field. Every route the console serves is
| in the specification. The permission each operation names is the one its
| route declares.
|
| The specification sits at the repository root. A test run that has only the
| application tree (the container runner) cannot read it: these tests then say
| so and skip rather than pass over a document they never opened.
*/

use Illuminate\Support\Facades\Http;
use Tests\Feature\MyTel\Api\ApiSpec;
use Tests\Feature\MyTel\Api\ApiWorld;

/**
 * The request body the specification documents for an operation, with the ids
 * it names pointing at rows of the world. The examples are written to be
 * realistic, so they name ids that only exist in a real installation; the
 * contract is about everything else in them.
 *
 * @param  array<string, mixed>  $world
 * @return array<string, mixed>|null
 */
function apiDocumentedRequest(string $method, string $path, array $world): ?array
{
    $body = ApiSpec::operation($method, $path)['requestBody']['content']['application/json']['example'] ?? null;

    if ($body === null) {
        return null;
    }

    $fromWorld = [
        'POST /api/v1/support-cases' => ['customer_id' => 'acmeCustomer'],
        'PUT /api/v1/support-cases/{supportCase}' => ['customer_id' => 'acmeCustomer'],
        'POST /api/v1/teams/{team}/members' => ['user_id' => 'acmeUser'],
        'POST /api/v1/teams/{team}/customers' => ['customer_id' => 'acmeCustomer'],
        'POST /api/v1/customers/{customer}/devices' => ['device_id' => 'acmeDevice'],
        'POST /api/v1/devices/{device}/assign' => ['user_id' => 'acmeUser', 'device_group_id' => 'acmeDeviceGroup'],
        'POST /api/v1/device-groups/{deviceGroup}/members' => ['device_id' => 'acmeDevice'],
        'DELETE /api/v1/device-groups/{deviceGroup}/members' => ['device_id' => 'acmeDevice'],
        'DELETE /api/v1/user-groups/{userGroup}/members' => ['user_id' => 'acmeUser'],
        'POST /api/v1/webhooks' => ['url' => 'http://127.0.0.1:9999/hook'],
    ];
    $named = $fromWorld[ApiSpec::name($method, $path)] ?? [];

    foreach ($body as $field => $value) {
        if ($field === 'organization_id') {
            $body[$field] = $world['acme']->getKey();
        }

        if (isset($named[$field])) {
            $body[$field] = $world[$named[$field]]->getKey();
        }
    }

    return $body;
}

it('answers every documented operation, called as documented, with a documented answer', function (string $method, string $path) {
    if (ApiSpec::isSentinel($path)) {
        $this->markTestSkipped(ApiSpec::UNREACHABLE);
    }

    // A webhook receiver that answers; SsrfGuard's range check is off for the loopback address.
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake(fn () => Http::response('', 204));

    $world = ApiWorld::world();

    $response = ApiWorld::call($this, $method, ApiWorld::uri($path, $world),
        ApiWorld::token($world['platform']), apiDocumentedRequest($method, $path, $world));

    ApiSpec::assertAnswer($response, $method, $path);
})->with(fn () => ApiSpec::operations());

it('documents every route of /api/v1, and no route that is missing', function () {
    ApiSpec::reachable() || $this->markTestSkipped(ApiSpec::UNREACHABLE);

    // The router's own answer for "method not allowed" is every other method of every
    // path (routes/api.php), not an endpoint: ApiWorld::routes() leaves those routes out.
    $served = array_map(fn ($route) => $route[0].' '.$route[1], ApiWorld::routes());

    $documented = array_keys(ApiSpec::operations());

    expect($served)->not->toBeEmpty()
        ->and(array_values(array_diff($served, $documented)))->toBe([], 'served, but not documented:')
        ->and(array_values(array_diff($documented, $served)))->toBe([], 'documented, but not served:');
});

it('names for every operation the permission its route declares, and the errors the route answers', function () {
    ApiSpec::reachable() || $this->markTestSkipped(ApiSpec::UNREACHABLE);

    // The directory reads the permission off the route table itself.
    $served = [];

    foreach (ApiWorld::call($this, 'GET', '/api/v1')->json('data.resources') as $resource) {
        foreach ($resource['endpoints'] as $endpoint) {
            $served[$endpoint['method'].' '.$endpoint['path']] = [$endpoint['permission'], $resource['platform_only']];
        }
    }

    $ids = [];
    $count = 0;

    foreach (ApiSpec::operations() as $name => [$method, $path]) {
        $operation = ApiSpec::operation($method, $path);
        $codes = array_map('strval', array_keys($operation['responses']));
        $count++;
        $ids[] = $operation['operationId'] ?? null;

        expect($served)->toHaveKey($name, "$name is not served")
            ->and($operation)->toHaveKey('operationId', $name)
            ->and($operation)->toHaveKeys(['summary', 'description', 'tags', 'security'], $name)
            ->and($operation['summary'])->not->toBe('', "$name has no summary")
            ->and($operation['description'])->not->toBe('', "$name has no description")
            // The permission is the route's, read from the route table by the directory.
            ->and($operation['x-permission'] ?? null)->toBe($served[$name][0], "$name: the documented permission")
            ->and($operation['x-platform-only'] ?? false)->toBe((bool) $served[$name][1], "$name: platform administrators only")
            // Every error the API answers is in the one envelope.
            ->and($codes)->toContain('401', $name)
            ->and(data_get($operation, 'responses.401.content.application/json.schema.$ref'))->toBe('#/components/schemas/Error', "$name: 401 is the Error envelope");

        if ($path !== '/api/v1') {
            expect($operation['security'])->toBe([['bearerAuth' => []]], "$name is behind a token");
        }

        if ($served[$name][0] !== null) {
            expect($codes)->toContain('403', $name);
        }

        if (str_contains($path, '{')) {
            expect($codes)->toContain('404', "$name");
        }

        if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            expect($codes)->toContain('422', $name)
                ->toContain('400', $name)
                ->and(data_get($operation, 'responses.422.content.application/json.schema.$ref'))
                ->toBe('#/components/schemas/ValidationError', "$name: 422 is the ValidationError envelope");
        }
    }

    expect($ids)->toEqual(array_unique($ids), 'operationIds are unique')
        ->and($count)->toBeGreaterThan(100);
});

it('is a readable OpenAPI 3.1 document that defines every schema it refers to', function () {
    ApiSpec::reachable() || $this->markTestSkipped(ApiSpec::UNREACHABLE);

    $document = ApiSpec::load();

    expect($document['openapi'])->toBe('3.1.0')
        ->and($document['info']['title'])->toBeString()->not->toBe('')
        ->and($document['info']['version'])->toBeString()->not->toBe('')
        ->and($document['servers'][0]['url'])->toBe('/')
        ->and($document['components']['securitySchemes']['bearerAuth']['scheme'])->toBe('http')
        ->and($document['components']['securitySchemes']['bearerAuth']['bearerFormat'])->toBeString();

    $names = [];

    array_walk_recursive($document, function (mixed $value, mixed $key) use (&$names): void {
        if ($key === '$ref' && is_string($value) && preg_match('#^#/components/schemas/([A-Za-z0-9_]+)$#', $value, $match)) {
            $names[] = $match[1];
        }
    });

    expect($names)->not->toBeEmpty();

    foreach (array_unique($names) as $name) {
        expect($document['components']['schemas'])->toHaveKey($name, "$name is referred to and not defined");
    }
});
