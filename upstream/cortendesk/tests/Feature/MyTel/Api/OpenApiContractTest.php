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

use App\MyTel\Models\Webhook;
use Illuminate\Support\Facades\Http;
use Tests\Feature\MyTel\Api\ApiSpec;
use Tests\Feature\MyTel\Api\ApiWorld;

/**
 * The request body the specification documents for an operation, with the ids
 * it names pointing at rows of the world. The examples are written to be
 * realistic, so they name ids that only exist in a real installation; the
 * contract is about everything else in them.
 */
function apiDocumentedRequest(string $method, string $path, array $world): ?array
{
    $body = ApiSpec::operation($method, $path)['requestBody']['content']['application/json']['example'] ?? null;

    if ($body === null) {
        return null;
    }

    $body = apiBodyFromExample($body, $world);

    // The documented receiver is a public name; the test's is the loopback address its fake answers.
    if ($path === '/api/v1/webhooks') {
        $body['url'] = 'http://127.0.0.1:9999/hook';
    }

    return $body;
}

/**
 * A documented request body as a request to a world: every id it names is the
 * id of a row of the world. A whole number under a field that names one row
 * ("user_id": 1, "organization_id": 1) takes that row's id; a list of them
 * ("tag_ids": [1]) becomes the list of that row's id, as long as it was.
 */
function apiBodyFromExample(array $body, array $world): array
{
    $rows = [
        'user_id' => 'acmeUser', 'owner_user_id' => 'acmeUser', 'account_manager_id' => 'acmeUser',
        'subject_id' => 'acmeUser', 'assignee_id' => 'acmeUser', 'parent_id' => 'acmeDepartment',
        'device_id' => 'acmeDevice', 'device_group_id' => 'acmeDeviceGroup', 'customer_id' => 'acmeCustomer',
        'organization_id' => 'acme',
    ];

    array_walk_recursive($body, function (mixed &$value, mixed $field) use ($rows, $world): void {
        if (is_int($value) && isset($rows[$field])) {
            $value = $world[$rows[$field]]->getKey();
        }
    });

    foreach (['user_group_ids' => 'acmeUserGroup', 'device_group_ids' => 'acmeDeviceGroup', 'tag_ids' => 'acmeTag'] as $field => $row) {
        if (isset($body[$field]) && is_array($body[$field])) {
            $body[$field] = array_map(fn () => $world[$row]->getKey(), $body[$field]);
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

    // The directory reads the permission off the route table itself. It is in no resource's
    // list, being the list: no permission, and a token is the one thing it does not need.
    $served = ['GET /api/v1' => [null, false]];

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

        expect(array_key_exists($name, $served))->toBeTrue("$name is not served")
            ->and($operation)->toHaveKeys(['operationId', 'summary', 'description', 'tags', 'security'], $name)
            ->and($operation['summary'])->toBeString()->not->toBe('', "$name has no summary")
            ->and($operation['description'])->toBeString()->not->toBe('', "$name has no description")
            // The permission is the route's, read from the route table by the directory.
            ->and($operation['x-permission'] ?? null)->toBe($served[$name][0], "$name: the documented permission")
            ->and($operation['x-platform-only'] ?? false)->toBe((bool) $served[$name][1], "$name: platform administrators only")
            // The request ceiling is on every route, and its refusal is in the envelope.
            ->and(in_array('429', $codes, true))->toBeTrue("$name does not document 429")
            ->and(data_get($operation, 'responses.429.content.application/json.schema.$ref'))->toBe('#/components/schemas/Error', "$name: 429 is the Error envelope");

        // Every refusal an operation documents leaves in the one envelope.
        foreach ($operation['responses'] as $code => $response) {
            if ((int) $code >= 400 && (int) $code < 500) {
                expect(in_array(data_get($response, 'content.application/json.schema.$ref'),
                    ['#/components/schemas/Error', '#/components/schemas/ValidationError'], true))->toBeTrue("$name: $code is the envelope");
            }
        }

        if ($path === '/api/v1') {
            // The directory needs no token, and so never answers 401.
            expect($operation['security'])->toBe([], "$name needs no token");
        } else {
            expect($operation['security'])->toBe([['bearerAuth' => []]], "$name is behind a token")
                ->and(in_array('401', $codes, true))->toBeTrue("$name does not document 401")
                ->and(data_get($operation, 'responses.401.content.application/json.schema.$ref'))->toBe('#/components/schemas/Error', "$name: 401 is the Error envelope");
        }

        if ($served[$name][0] !== null) {
            expect(in_array('403', $codes, true))->toBeTrue("$name needs a permission and does not document 403");
        }

        if (str_contains($path, '{')) {
            expect(in_array('404', $codes, true))->toBeTrue("$name names a row and does not document 404");
        }

        // A write that takes fields says what it answers when they fail, and when its body is not one object.
        if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && isset($operation['requestBody'])) {
            expect(in_array('422', $codes, true))->toBeTrue("$name takes fields and does not document 422")
                ->and(in_array('400', $codes, true))->toBeTrue("$name takes a body and does not document 400")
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
        ->and($document['components']['securitySchemes']['bearerAuth']['type'])->toBe('http')
        ->and($document['components']['securitySchemes']['bearerAuth']['scheme'])->toBe('bearer')
        ->and($document['components']['securitySchemes']['bearerAuth']['bearerFormat'])->toBeString()->not->toBe('');

    $names = [];

    array_walk_recursive($document, function (mixed $value, mixed $key) use (&$names): void {
        if ($key === '$ref' && is_string($value) && preg_match('{^#/components/schemas/([A-Za-z0-9_]+)$}', $value, $match)) {
            $names[] = $match[1];
        }
    });

    expect($names)->not->toBeEmpty();

    foreach (array_unique($names) as $name) {
        expect(array_key_exists($name, $document['components']['schemas']))->toBeTrue("$name is referred to and not defined");
    }
});

it('names the webhook events as the console does, everywhere it names them', function () {
    ApiSpec::reachable() || $this->markTestSkipped(ApiSpec::UNREACHABLE);

    // Every list of the document that holds one of the events: the bodies of create and
    // update, and the answer. A name the document made up would be a 422 for a reader.
    $enums = [];

    $walk = function (mixed $node, mixed $key = null) use (&$walk, &$enums): void {
        if (! is_array($node)) {
            return;
        }

        if ($key === 'enum' && in_array('support_case.created', $node, true)) {
            $enums[] = $node;
        }

        foreach ($node as $name => $child) {
            $walk($child, $name);
        }
    };

    $walk(ApiSpec::load());

    expect($enums)->toHaveCount(3);

    foreach ($enums as $enum) {
        expect($enum)->toBe(Webhook::EVENTS);
    }
});
