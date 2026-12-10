<?php

/*
|--------------------------------------------------------------------------
| API-002 / API-003 — authorization of /api/v1
|--------------------------------------------------------------------------
|
| A route of the API answers only to a token that is valid — active, neither
| revoked nor expired, its owner active and still allowed to manage tokens —
| and that holds the permission the route declares. The refusals are the one
| envelope, whatever layer refused.
*/

use App\Models\ApiToken;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Api\PlatformOnly;
use Tests\Feature\MyTel\Api\ApiWorld;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('answers the directory without a token, and nothing else', function () {
    $routes = array_values(array_filter(ApiWorld::routes(), fn ($route) => $route[1] !== '/api/v1'));

    expect(count($routes))->toBeGreaterThan(100);

    ApiWorld::call($this, 'GET', '/api/v1')->assertOk()->assertJsonPath('code', 0)
        ->assertJsonPath('data.version', config('cortendesk.api_version'));

    foreach ($routes as [$method, $path]) {
        $path = preg_replace('/\{\w+\}/', '1', $path);
        $response = ApiWorld::call($this, $method, $path, null, in_array($method, ['POST', 'PUT', 'PATCH'], true) ? '{}' : null);

        expect($response->getStatusCode())->toBe(401, "$method $path without a token")
            ->and($response->json())->toBe(ApiWorld::error(401, 'Unauthenticated.'), "$method $path without a token");
    }
});

it('refuses a token that is unknown, revoked, expired, or whose owner is gone or disabled', function () {
    $platform = User::factory()->admin()->create();

    $inactive = ApiWorld::issue($platform);
    $inactive[0]->update(['is_active' => false]);     // revoked the way releases before revoked_at did

    $revoked = ApiWorld::issue($platform);
    $revoked[0]->revoke();

    $orphan = ApiWorld::issue(User::factory()->create());
    $orphan[0]->user->delete();

    $disabled = ApiWorld::issue(User::factory()->create());
    $disabled[0]->user->update(['is_active' => false]);

    $cases = [
        'unknown' => 'cdk_'.str_repeat('x', 40),
        'inactive' => $inactive[1],
        'revoked' => $revoked[1],
        'expired' => ApiWorld::issue($platform, [], now()->subSecond())[1],
        'owner deleted' => $orphan[1],
        'owner disabled' => $disabled[1],
    ];

    foreach ($cases as $case => $token) {
        $response = ApiWorld::call($this, 'GET', '/api/v1/users', $token);

        expect($response->getStatusCode())->toBe(401, $case)->and($response->json())->toBe(ApiWorld::error(401, 'Unauthenticated.'), $case);
    }

    // A token is good until the moment it expires: one that expires later works.
    ApiWorld::call($this, 'GET', '/api/v1/users', ApiWorld::issue($platform, [], now()->addHour())[1])->assertOk();
});

it('answers 403 in the envelope on every guarded route for a token without the permission the route declares', function () {
    $world = ApiWorld::world();
    $tokens = [];
    $guarded = 0;

    foreach (ApiWorld::routes() as [$method, $path, $permission]) {
        if ($permission === null) {
            continue;
        }

        $guarded++;
        [$resource, $level] = explode(':', $permission);

        // Everything else at its highest level; the one the route needs one step short.
        $tokens[$permission] ??= ApiWorld::token($world['platform'],
            array_merge(ApiWorld::all([$resource]), [$resource => $level === 'rw' ? 'r' : 'none']));

        $response = ApiWorld::call($this, $method, preg_replace('/\{\w+\}/', '1', $path), $tokens[$permission],
            in_array($method, ['POST', 'PUT', 'PATCH'], true) ? '{}' : null);

        expect($response->getStatusCode())->toBe(403, "$method $path")
            ->and($response->json())->toBe(ApiWorld::error(403, "Token lacks '$level' permission on '$resource'."), "$method $path");
    }

    expect($guarded)->toBeGreaterThan(100);
});

it('lets a token with no permission at all reach the console state, and nothing else', function () {
    $token = ApiWorld::token(User::factory()->admin()->create(), array_fill_keys(ApiToken::RESOURCES, 'none'));

    ApiWorld::call($this, 'GET', '/api/v1/health', $token)->assertOk();
    ApiWorld::call($this, 'GET', '/api/v1/sessions', $token)->assertForbidden();
    ApiWorld::call($this, 'GET', '/api/v1/tokens', $token)->assertForbidden();
});

it('refuses the body of a write that is not one JSON object, after the token', function () {
    $token = ApiWorld::token(User::factory()->admin()->create());

    foreach (['[1, 2, 3]', '"name"', '42', '{"name": '] as $body) {
        ApiWorld::call($this, 'POST', '/api/v1/customers', $token, $body)
            ->assertStatus(400)->assertExactJson(ApiWorld::error(400, 'The request body must be one JSON object.'));
    }

    // `[]` is what a client sends for "no fields": read as an object with none, so that
    // the route says what is missing (and what the upstream test suite sends keeps working).
    ApiWorld::call($this, 'POST', '/api/v1/customers', $token, '[]')
        ->assertStatus(422)->assertJsonValidationErrors('contact_person');

    // A token that is not valid is refused first, whatever the body says.
    ApiWorld::call($this, 'POST', '/api/v1/customers', null, '[1, 2, 3]')
        ->assertStatus(401)->assertExactJson(ApiWorld::error(401, 'Unauthenticated.'));
});

it('keeps the organizations to platform administrators, whatever an organization token holds', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin'], ['organization' => 'rw']);
    $organization = $world['globex'];
    $id = $organization->getKey();

    $calls = [
        ['GET', '/api/v1/organizations', null],
        ['POST', '/api/v1/organizations', ['name' => 'Hooli']],
        ['GET', "/api/v1/organizations/$id", null],
        ['PUT', "/api/v1/organizations/$id", ['name' => 'Hooli']],
        ['POST', "/api/v1/organizations/$id/disable", null],
        ['POST', "/api/v1/organizations/$id/enable", null],
        ['DELETE', "/api/v1/organizations/$id", null],
    ];

    foreach ($calls as [$method, $path, $body]) {
        ApiWorld::call($this, $method, $path, $token, $body)
            ->assertForbidden()->assertExactJson(ApiWorld::error(403, PlatformOnly::message()));
    }

    // The answer does not tell whether an organization of that id exists.
    ApiWorld::call($this, 'GET', '/api/v1/organizations/999999', $token)
        ->assertForbidden()->assertExactJson(ApiWorld::error(403, PlatformOnly::message()));

    expect($organization->fresh()->name)->toBe('Globex')->and($organization->fresh()->is_active)->toBeTrue();

    // Its own departments are its own to manage.
    ApiWorld::call($this, 'GET', '/api/v1/departments', $token)->assertOk()->assertJsonPath('total', 1);
});

it('takes the access with an area its owner loses after the token was issued', function () {
    // A delegated administrator of no organization: devices and tokens, nothing else.
    $role = Role::create(['name' => 'Scripted devices', 'permissions' => array_merge(ApiWorld::all(['device']), ['device' => 'rw'])]);
    $delegated = User::factory()->create(['username' => 'delegated', 'role_id' => $role->getKey()]);
    [$row, $token] = ApiToken::issue($delegated, 'script', ['device' => 'rw']);
    $device = Tenancy::device();

    ApiWorld::call($this, 'GET', '/api/v1/devices', $token)->assertOk();
    ApiWorld::call($this, 'POST', "/api/v1/devices/{$device->getKey()}/disable", $token)->assertOk();
    ApiWorld::call($this, 'POST', "/api/v1/devices/{$device->getKey()}/enable", $token)->assertOk();

    // The owner is reduced to viewing devices: the token, which says "rw", is reduced with it.
    $role->update(['permissions' => array_merge(ApiWorld::all(['device']), ['device' => 'r'])]);

    ApiWorld::call($this, 'GET', '/api/v1/devices', $token)->assertOk();
    ApiWorld::call($this, 'POST', "/api/v1/devices/{$device->getKey()}/disable", $token)
        ->assertForbidden()->assertExactJson(ApiWorld::error(403, "Token lacks 'rw' permission on 'device'."));

    // The owner loses the right to manage tokens: the token dies with it.
    $role->update(['permissions' => array_merge(ApiWorld::all(['token']), ['token' => 'none'])]);

    ApiWorld::call($this, 'GET', '/api/v1/devices', $token)->assertUnauthorized();

    expect($row->fresh()->levelFor('device'))->toBe('rw');
});

it('takes an add-only grant with the address-book access its owner loses', function () {
    $world = ApiWorld::world();
    $acme = $world['acme'];
    // An account of Acme that may do everything, tokens included; its role is one of Acme, as it must be.
    $role = Role::forceCreate(['name' => 'Acme scripted', 'organization_id' => $acme->getKey(), 'permissions' => ApiWorld::all()]);
    $owner = User::factory()->create(['username' => 'acme.script', 'organization_id' => $acme->getKey(), 'role_id' => $role->getKey()]);
    [$row, $token] = ApiToken::issue($owner, 'rollout', ['token' => 'rw'], null, [$world['acmeBook']->getKey()]);
    $path = '/api/v1/address-books/'.$world['acmeBook']->getKey().'/peers';

    expect($row->fresh()->address_book_add)->toBe([$world['acmeBook']->getKey()]);

    // The token adds to that book, and to nothing else.
    ApiWorld::call($this, 'POST', $path, $token, ['rustdesk_id' => '710000009'])->assertCreated();
    ApiWorld::call($this, 'GET', '/api/v1/address-books', $token)->assertForbidden();

    // The owner is reduced to reading address books: the grant goes with it.
    $role->update(['permissions' => array_merge(ApiWorld::all(['address_book']), ['address_book' => 'r'])]);

    ApiWorld::call($this, 'POST', $path, $token, ['rustdesk_id' => '710000010'])
        ->assertForbidden()->assertExactJson(ApiWorld::error(403, "Token lacks 'rw' permission on 'address_book'."));

    // What the token is otherwise for stays.
    ApiWorld::call($this, 'GET', '/api/v1/tokens', $token)->assertOk();

    expect($world['acmeBook']->entries()->count())->toBe(2);
});
