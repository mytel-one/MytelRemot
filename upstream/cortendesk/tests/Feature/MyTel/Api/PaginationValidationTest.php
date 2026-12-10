<?php

/*
|--------------------------------------------------------------------------
| API-004 — one pagination shape, one validation shape, one error shape
|--------------------------------------------------------------------------
*/

use App\Models\AlarmLog;
use App\Models\AuditConnection;
use App\Models\ApiToken;
use App\Models\AuditFileTransfer;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Invitation;
use App\Models\User;
use App\Models\UserGroup;
use App\MyTel\Models\Customer;
use App\MyTel\Models\Department;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\MyTel\Api\ApiWorld;
use Tests\Feature\MyTel\Tenancy\Tenancy;

/** The routes of /api/v1 that answer a list, as "GET /path". */
/** The GET routes of /api/v1 that answer a page: every collection, and not the directory, the console state, a single row, or a list inside one resource (a plain array). */
function apiListRoutes(): array
{
    return array_values(array_map(fn ($route) => $route[1], array_filter(ApiWorld::routes(), fn ($route) => $route[0] === 'GET'
        && ! str_contains($route[1], '{')
        && ! in_array($route[1], ['/api/v1', '/api/v1/health', '/api/v1/relay-status'], true))));
}

it('answers every list route in the one pagination shape', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);

    // A second row wherever the world has one, so that a page of one is a real page.
    $id = $world['acme']->getKey();
    User::factory()->create(['username' => 'second.user']);
    Tenancy::device($world['acme'], '710000003');
    UserGroup::forceCreate(['name' => 'Second user group', 'organization_id' => $id]);
    Department::forceCreate(['organization_id' => $id, 'name' => 'Second desks']);
    Team::forceCreate(['organization_id' => $id, 'name' => 'Second team']);
    Tenancy::customer($world['acme'], 'Second Customer');
    SupportCase::forceCreate(['organization_id' => $id, 'customer_id' => $world['acmeCustomer']->getKey(), 'subject' => 'Second case']);
    Webhook::forceCreate(['organization_id' => $id, 'name' => 'Second hook', 'url' => 'http://127.0.0.1:9999/hook', 'secret' => 'whsec_second', 'events' => [Webhook::EVENT_CASE_CREATED]]);
    tap(Invitation::issue(['email' => 'second@invite.test', 'username' => 'second.invite'])[0])->forceFill(['organization_id' => $id])->save();

    // Two sessions still open, so that /sessions/active has a second page too.
    foreach (['710000001', '710000003'] as $n => $rustdeskId) {
        AuditConnection::create([
            'action' => 'new', 'rustdesk_id' => $rustdeskId, 'from_peer' => '700000009', 'ip' => '198.51.100.8',
            'conn_type' => 1, 'session_id' => 'open-'.$n,
        ]);
    }

    foreach (['710000001', '710000001'] as $n => $rustdeskId) {
        AuditFileTransfer::create([
            'rustdesk_id' => $rustdeskId, 'from_peer' => '222', 'from_name' => 'ctrl', 'path' => '',
            'info' => '{}', 'is_file' => false, 'direction' => 0, 'file_count' => 1, 'ip' => '1.2.3.4', 'uuid' => 'u'.$n,
        ]);
        AlarmLog::create(['rustdesk_id' => $rustdeskId, 'uuid' => 'a'.$n, 'typ' => 1, 'info' => '{}']);
        ConsoleAudit::create(['user_id' => $world['platform']->getKey(), 'username' => 'platform.admin', 'action' => 'user.create', 'summary' => 'Created user x', 'ip' => '127.0.0.1']);
    }

    $lists = [
        '/api/v1/users', '/api/v1/devices', '/api/v1/user-groups', '/api/v1/device-groups', '/api/v1/address-books',
        '/api/v1/audits/conn', '/api/v1/audits/file', '/api/v1/audits/alarm', '/api/v1/audits/console',
        '/api/v1/sessions', '/api/v1/sessions/active', '/api/v1/organizations', '/api/v1/departments', '/api/v1/teams',
        '/api/v1/customers', '/api/v1/support-cases', '/api/v1/webhooks', '/api/v1/invitations', '/api/v1/tokens',
    ];

    // The route table and this list agree: every list route is covered, and names one that exists.
    expect(array_values(array_diff(apiListRoutes(), $lists)))->toBe([], 'list routes the test does not cover')
        ->and(array_values(array_diff($lists, apiListRoutes())))->toBe([], 'list routes that do not exist');

    foreach ($lists as $path) {
        $page = ApiWorld::call($this, 'GET', $path.'?page_size=1&page=2', $token)->assertOk("$path")->json();

        expect(array_keys($page))->toBe(['code', 'data', 'total', 'current', 'total_pages', 'per_page', 'message'], $path)
            ->and($page['code'])->toBe(0, $path)->and($page['message'])->toBe('', $path)
            ->and($page['per_page'])->toBe(1, $path)->and($page['current'])->toBe(2, $path)
            ->and(count($page['data']))->toBe(1, $path)
            ->and($page['total'])->toBeGreaterThanOrEqual(2, $path)
            ->and($page['total_pages'])->toBe($page['total'], $path);
    }
});

it('clamps the page size: 50 unless given, never below 1 or above 200', function () {
    $token = ApiWorld::token(User::factory()->admin()->create());

    foreach ([
        '' => 50, '?page_size=3' => 3, '?per_page=4' => 4, '?page_size=1000' => 200, '?page_size=0' => 1,
        '?page_size=-5' => 1, '?page_size=abc' => 50, '?page_size=' => 50, '?page_size=2.7' => 2,
    ] as $query => $expected) {
        expect(ApiWorld::call($this, 'GET', '/api/v1/users'.$query, $token)->assertOk()->json('per_page'))->toBe($expected, $query ?: '(no parameter)');
    }
});

it('answers every write route, sent an empty object, with a success or the one 422, and never anything else', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);

    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake(fn () => Http::response('', 204));

    $writes = 0;

    foreach (ApiWorld::routes() as [$method, $path]) {
        if (! in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            continue;
        }

        $writes++;
        $uri = ApiWorld::uri($path, $world);

        // Each route starts from the world as it was, whatever the one before did.
        DB::beginTransaction();

        try {
            $response = ApiWorld::call($this, $method, $uri, $token, []);
        } finally {
            DB::rollBack();
        }

        $status = $response->getStatusCode();
        $body = $response->json();
        $name = "$method $path";

        expect(in_array($status, [200, 201, 422], true))->toBeTrue("$name answered $status");

        if ($status === 422) {
            expect($body)->toHaveKeys(['code', 'data', 'message', 'errors'], $name)
                ->and($body['code'])->toBe(422, $name)->and($body['data'])->toBeNull($name)
                ->and($body['errors'])->not->toBe([], $name)
                ->and($body['message'])->toBeString($name)->not->toBe('', $name);

            foreach ($body['errors'] as $field => $messages) {
                expect($field)->toBeString()->and($messages)->toBeArray()->not->toBe([], "$name: $field");

                foreach ($messages as $message) {
                    expect($message)->toBeString()->not->toBe('', "$name: $field");
                }
            }
        } else {
            expect(array_keys($body))->toBe(['code', 'data', 'message'], $name)->and($body['code'])->toBe(0, $name);
        }
    }

    expect($writes)->toBeGreaterThan(40);
});

it('names the fields that failed, one message each', function () {
    $token = ApiWorld::token(User::factory()->admin()->create());
    config(['mytel.webhooks.allow_private_networks' => true]);

    $cases = [
        ['/api/v1/customers', [], ['contact_person']],
        ['/api/v1/customers', ['contact_person' => 'Ann', 'email' => 'not-an-address'], ['email']],
        ['/api/v1/users', [], ['username', 'password']],
        ['/api/v1/users', ['username' => 'weak', 'password' => 'short'], ['password']],
        ['/api/v1/departments', ['name' => 'Desks', 'parent_id' => 999999], ['parent_id']],
        ['/api/v1/support-cases', ['customer_id' => 'abc', 'subject' => ''], ['customer_id', 'subject']],
        ['/api/v1/webhooks', ['name' => 'Hook', 'url' => 'http://127.0.0.1:9999/hook', 'events' => ['bogus']], ['events.0']],
        ['/api/v1/organizations', ['name' => 'Initech', 'limits' => ['max_users' => 0]], ['limits.max_users']],
        ['/api/v1/tokens', ['name' => 'Nothing', 'permissions' => ['bogus' => 'rw']], ['permissions']],
    ];

    foreach ($cases as [$path, $body, $fields]) {
        $response = ApiWorld::call($this, 'POST', $path, $token, $body)->assertStatus(422);

        expect($response->json('code'))->toBe(422, $path)
            ->and(array_keys($response->json('errors')))->toEqualCanonicalizing($fields, "$path with ".json_encode($body));
    }
});

it('answers a row that is not there, a method a path does not take, a path it does not serve, and the ceiling, in the envelope', function () {
    $token = ApiWorld::token(User::factory()->admin()->create());

    // A row of any resource: found by nobody, so "not found" and nothing about which model.
    // (The member route takes DELETE only; a GET there is a 405, below.)
    foreach (['GET /api/v1/users/999999', 'GET /api/v1/customers/999999', 'GET /api/v1/departments/999999', 'DELETE /api/v1/teams/1/members/999999'] as $name) {
        [$method, $path] = explode(' ', $name);

        ApiWorld::call($this, $method, $path, $token)->assertNotFound()->assertExactJson(['code' => 404, 'data' => null, 'message' => 'Not found.']);
    }

    ApiWorld::call($this, 'POST', '/api/v1/health', $token)->assertStatus(405)
        ->assertExactJson(['code' => 405, 'data' => null, 'message' => 'Method not allowed.'])
        ->assertHeader('Allow', 'GET');
    ApiWorld::call($this, 'GET', '/api/v1/nowhere', $token)->assertNotFound()
        ->assertExactJson(['code' => 404, 'data' => null, 'message' => 'Not found.']);

    // The request ceiling: 120 a minute on one route for one address, then 429 with the envelope and Retry-After.

    for ($n = 1; $n <= 120; $n++) {
        ApiWorld::call($this, 'GET', '/api/v1')->assertOk();
    }

    ApiWorld::call($this, 'GET', '/api/v1')->assertStatus(429)
        ->assertExactJson(['code' => 429, 'data' => null, 'message' => 'Too Many Attempts.'])
        ->assertHeader('Retry-After');
});
