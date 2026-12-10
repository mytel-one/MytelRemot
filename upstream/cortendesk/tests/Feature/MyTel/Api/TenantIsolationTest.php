<?php

/*
|--------------------------------------------------------------------------
| API-002 — tenant isolation of /api/v1
|--------------------------------------------------------------------------
|
| A token of an account that belongs to an organization sees and changes that
| organization's rows and no other. Nothing here filters a row of its own:
| the tenant scope of the tenancy package (ADR-006) holds every query to the
| organization of the account behind the token, so a row of another
| organization is not found, and a request that tries to file a row into one
| or join one is refused before anything is written. A platform administrator
| sees everything. An account that is held to nothing at all — of no
| organization, where several are installed — reads no tenant row, and writes
| none: the one rule, on both sides.
*/

use App\Models\AddressBook;
use App\Models\AddressBookEntry;
use App\Models\AddressBookRule;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\MyTel\Models\Customer;
use App\MyTel\Models\CustomerNote;
use App\MyTel\Models\Department;
use App\MyTel\Models\Organization;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
use App\MyTel\Tenancy\OrganizationRegistry;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\MyTel\Api\ApiWorld;
use Tests\Feature\MyTel\Tenancy\Tenancy;

/** The rows of Globex an API call could change, each as "it still exists and is as it was". @param  array<string, mixed>  $world  @return array<string, mixed> */
function apiSnapshot(array $world): array
{
    // The tenant scope follows the account of the last request made. A count of the
    // whole installation is taken with no account bound, before and after alike.
    app('auth')->forgetGuards();

    return [
        'users' => User::count(),
        'active users' => User::where('is_active', true)->count(),
        'devices' => Device::withTrashed()->count(),
        'live devices' => Device::count(),
        'departments' => Department::count(),
        'teams' => Team::count(),
        'customers' => Customer::count(),
        'cases' => SupportCase::count(),
        'notes' => CustomerNote::count(),
        'webhooks' => Webhook::count(),
        'invitations' => Invitation::count(),
        'books' => AddressBook::count(),
        'groups' => UserGroup::count(),
        'floors' => DeviceGroup::count(),
        'peers' => AddressBookEntry::count(),
        'rules' => AddressBookRule::count(),
        'team members' => DB::table('team_user')->count(),
        'team customers' => DB::table('customer_team')->count(),
        'customer devices' => DB::table('customer_device')->count(),
        'globex admin' => $world['globexAdmin']->fresh()->attributesToArray(),
        'globex department' => $world['globexDepartment']->fresh()->attributesToArray(),
        'globex team' => $world['globexTeam']->fresh()->attributesToArray(),
        'globex customer' => $world['globexCustomer']->fresh()->attributesToArray(),
        'globex case' => $world['globexSupportCase']->fresh()->attributesToArray(),
        'globex webhook' => $world['globexWebhook']->fresh()->attributesToArray(),
    ];
}

it('answers an organization token with the rows of its own organization only, on every list', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);

    $lists = [
        '/api/v1/users' => ['acmeAdmin', 'acmeUser'],
        '/api/v1/devices' => ['acmeDevice'],
        '/api/v1/user-groups' => ['acmeUserGroup'],
        '/api/v1/device-groups' => ['acmeDeviceGroup'],
        '/api/v1/address-books' => ['acmeBook'],
        '/api/v1/departments' => ['acmeDepartment'],
        '/api/v1/teams' => ['acmeTeam'],
        '/api/v1/customers' => ['acmeCustomer'],
        '/api/v1/support-cases' => ['acmeSupportCase'],
        '/api/v1/webhooks' => ['acmeWebhook'],
        '/api/v1/invitations' => ['acmeInvitation'],
    ];

    foreach ($lists as $path => $keys) {
        $response = ApiWorld::call($this, 'GET', $path, $token)->assertOk();
        $expected = collect($keys)->map(fn ($key) => (int) $world[$key]->getKey())->sort()->values()->all();

        expect($response->json('total'))->toBe(count($keys), $path)
            ->and(collect($response->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all())->toBe($expected, $path);
    }

    // The log tables name a device: they follow its organization.
    $sessions = ApiWorld::call($this, 'GET', '/api/v1/sessions', $token)->assertOk()->json('data');

    expect(count($sessions))->toBe(2)->and(collect($sessions)->pluck('rustdesk_id')->unique()->all())->toBe(['710000001']);
    expect(ApiWorld::call($this, 'GET', '/api/v1/sessions/active', $token)->json('total'))->toBe(1);
    expect(ApiWorld::call($this, 'GET', '/api/v1/audits/conn', $token)->json('total'))->toBe(2);
});

it('does not find a row of another organization, and leaves it untouched, on every show and write', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);

    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();

    $acme = fn (string $key): int => (int) $world[$key]->getKey();
    $calls = [
        ['GET', '/api/v1/users/{globexAdmin}'], ['POST', '/api/v1/users/{globexAdmin}/disable'],
        ['POST', '/api/v1/users/{globexAdmin}/enable'], ['POST', '/api/v1/users/{globexAdmin}/force-logout'],
        ['DELETE', '/api/v1/users/{globexAdmin}'],
        ['GET', '/api/v1/devices/{globexDevice}'], ['POST', '/api/v1/devices/{globexDevice}/disable'],
        ['POST', '/api/v1/devices/{globexDevice}/enable'], ['DELETE', '/api/v1/devices/{globexDevice}'],
        ['POST', '/api/v1/devices/{globexDevice}/assign', ['user_id' => $acme('acmeUser')]],
        ['GET', '/api/v1/departments/{globexDepartment}'], ['PUT', '/api/v1/departments/{globexDepartment}', ['name' => 'Renamed']],
        ['DELETE', '/api/v1/departments/{globexDepartment}'],
        ['GET', '/api/v1/teams/{globexTeam}'], ['PUT', '/api/v1/teams/{globexTeam}', ['name' => 'Renamed']],
        ['DELETE', '/api/v1/teams/{globexTeam}'],
        ['POST', '/api/v1/teams/{globexTeam}/members', ['user_id' => $acme('acmeUser')]],
        ['DELETE', '/api/v1/teams/{globexTeam}/members/{acmeUser}'],
        ['POST', '/api/v1/teams/{globexTeam}/customers', ['customer_id' => $acme('acmeCustomer')]],
        ['DELETE', '/api/v1/teams/{globexTeam}/customers/{acmeCustomer}'],
        ['GET', '/api/v1/customers/{globexCustomer}'], ['PUT', '/api/v1/customers/{globexCustomer}', ['note' => 'Renamed']],
        ['DELETE', '/api/v1/customers/{globexCustomer}'],
        ['POST', '/api/v1/customers/{globexCustomer}/enable'], ['POST', '/api/v1/customers/{globexCustomer}/disable'],
        ['GET', '/api/v1/customers/{globexCustomer}/notes'], ['POST', '/api/v1/customers/{globexCustomer}/notes', ['body' => 'Hello']],
        ['GET', '/api/v1/customers/{globexCustomer}/devices'], ['POST', '/api/v1/customers/{globexCustomer}/devices', ['device_id' => $acme('acmeDevice')]],
        ['DELETE', '/api/v1/customers/{globexCustomer}/devices/{acmeDevice}'],
        ['GET', '/api/v1/support-cases/{globexSupportCase}'], ['PUT', '/api/v1/support-cases/{globexSupportCase}', ['status' => 'closed']],
        ['DELETE', '/api/v1/support-cases/{globexSupportCase}'],
        ['GET', '/api/v1/webhooks/{globexWebhook}'], ['PUT', '/api/v1/webhooks/{globexWebhook}', ['name' => 'Renamed']],
        ['DELETE', '/api/v1/webhooks/{globexWebhook}'], ['POST', '/api/v1/webhooks/{globexWebhook}/rotate-secret'],
        ['POST', '/api/v1/webhooks/{globexWebhook}/test'],
        ['DELETE', '/api/v1/invitations/{globexInvitation}'],
        ['GET', '/api/v1/address-books/{globexBook}'], ['PUT', '/api/v1/address-books/{globexBook}', ['name' => 'Renamed']],
        ['DELETE', '/api/v1/address-books/{globexBook}'], ['GET', '/api/v1/address-books/{globexBook}/peers'],
        ['POST', '/api/v1/address-books/{globexBook}/peers', ['rustdesk_id' => '700000001']],
    ];
    $before = apiSnapshot($world);

    foreach ($calls as $call) {
        [$method, $template] = $call;
        $path = ApiWorld::uri($template, $world);
        $response = ApiWorld::call($this, $method, $path, $token, $call[2] ?? null);

        expect($response->getStatusCode())->toBe(404, "$method $path")
            ->and($response->json())->toBe(['code' => 404, 'data' => null, 'message' => 'Not found.'], "$method $path");
    }

    expect(apiSnapshot($world))->toBe($before, 'a row of another organization was changed');

    Http::assertNothingSent();
});

it('refuses to file a row into another organization, or to join one to it, and writes nothing', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);
    $id = fn (string $key): int => (int) $world[$key]->getKey();
    // The same calls, each naming a row that is not there at all where it named Globex's.
    $none = fn (string $key): int => str_starts_with($key, 'globex') ? 999999 : $id($key);

    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();

    $calls = [
        // Another organization named in organization_id: 403.
        ['POST', '/api/v1/departments', fn ($x) => ['name' => 'Sneaked', 'organization_id' => $x('globex')], 403],
        ['POST', '/api/v1/teams', fn ($x) => ['name' => 'Sneaked', 'organization_id' => $x('globex')], 403],
        ['POST', '/api/v1/customers', fn ($x) => ['contact_person' => 'Sneak', 'organization_id' => $x('globex')], 403],
        ['POST', '/api/v1/webhooks', fn ($x) => ['name' => 'Sneaked', 'url' => 'http://127.0.0.1:9999/hook', 'events' => ['support_case.created'], 'organization_id' => $x('globex')], 403],
        ['POST', '/api/v1/invitations', fn ($x) => ['email' => 'sneak@example.com', 'username' => 'sneak', 'organization_id' => $x('globex')], 403],

        // A row of another organization named in the body: 422, on the field.
        ['POST', '/api/v1/departments', fn ($x) => ['name' => 'Sneaked', 'parent_id' => $x('globexDepartment')], 422],
        ['PUT', '/api/v1/departments/{acmeDepartment}', fn ($x) => ['parent_id' => $x('globexDepartment')], 422],
        ['PUT', '/api/v1/departments/{acmeDepartment}', fn ($x) => ['organization_id' => $x('globex')], 422],
        ['POST', '/api/v1/customers', fn ($x) => ['contact_person' => 'Sneak', 'account_manager_id' => $x('globexAdmin')], 422],
        ['PUT', '/api/v1/customers/{acmeCustomer}', fn ($x) => ['account_manager_id' => $x('globexAdmin')], 422],
        ['POST', '/api/v1/support-cases', fn ($x) => ['customer_id' => $x('globexCustomer'), 'subject' => 'Sneaked'], 422],
        ['POST', '/api/v1/support-cases', fn ($x) => ['customer_id' => $x('acmeCustomer'), 'subject' => 'Sneaked', 'assignee_id' => $x('globexAdmin')], 422],
        ['PUT', '/api/v1/support-cases/{acmeSupportCase}', fn ($x) => ['assignee_id' => $x('globexAdmin')], 422],
        ['POST', '/api/v1/teams/{acmeTeam}/members', fn ($x) => ['user_id' => $x('globexAdmin')], 422],
        ['POST', '/api/v1/teams/{acmeTeam}/customers', fn ($x) => ['customer_id' => $x('globexCustomer')], 422],
        ['POST', '/api/v1/customers/{acmeCustomer}/devices', fn ($x) => ['device_id' => $x('globexDevice')], 422],
        ['POST', '/api/v1/address-books', fn ($x) => ['name' => 'Sneaked', 'owner_user_id' => $x('globexAdmin')], 422],
        ['PUT', '/api/v1/address-books/{acmeBook}', fn ($x) => ['owner_user_id' => $x('globexAdmin')], 422],
        ['POST', '/api/v1/address-books/{acmeBook}/rules', fn ($x) => ['subject_type' => 'user', 'subject_id' => $x('globexAdmin'), 'permission' => AddressBookRule::PERM_READ], 422],
        ['PUT', '/api/v1/address-books/{acmeBook}/rules/{acmeRule}', fn ($x) => ['subject_type' => 'user', 'subject_id' => $x('globexAdmin')], 422],
        ['POST', '/api/v1/invitations', fn ($x) => ['email' => 'sneak@example.com', 'username' => 'sneak', 'device_group_ids' => [$x('globexDeviceGroup')]], 422],

        // A row of another organization named where one is joined to another: 404, as the read of that row answers.
        ['POST', '/api/v1/devices/{acmeDevice}/assign', fn ($x) => ['user_id' => $x('globexAdmin')], 404],
        ['POST', '/api/v1/devices/{acmeDevice}/assign', fn ($x) => ['device_group_id' => $x('globexDeviceGroup')], 404],
        ['POST', '/api/v1/user-groups/{acmeUserGroup}/members', fn ($x) => ['user_id' => $x('globexAdmin')], 404],
        ['DELETE', '/api/v1/user-groups/{acmeUserGroup}/members', fn ($x) => ['user_id' => $x('globexAdmin')], 404],
        ['POST', '/api/v1/device-groups/{acmeDeviceGroup}/members', fn ($x) => ['device_id' => $x('globexDevice')], 404],
        ['DELETE', '/api/v1/device-groups/{acmeDeviceGroup}/members', fn ($x) => ['device_id' => $x('globexDevice')], 404],
    ];
    $before = apiSnapshot($world);

    foreach ($calls as [$method, $template, $body, $status]) {
        $path = ApiWorld::uri($template, $world);
        $answers = [];

        // Once naming the row of another organization, once a row that is not there at all.
        foreach (['theirs' => $id, 'missing' => $none] as $kind => $named) {
            $response = ApiWorld::call($this, $method, $path, $token, $body($named));

            expect($response->getStatusCode())->toBe($status, "$method $path, $kind")
                ->and($response->json('code'))->toBe($status, "$method $path, $kind")
                ->and($response->json('data'))->toBeNull("$method $path, $kind wrote something back");

            $answers[$kind] = ['errors' => $response->json('errors'), 'message' => $response->json('message')];
        }

        // The two cannot be told apart. A body attribute that names a row never says that
        // the row is of another organization; organization_id keeps its one answer, 403.
        expect($answers['missing'])->toBe($answers['theirs'], "$method $path");

        if ($status === 422) {
            expect(stripos((string) json_encode($answers['theirs']), 'another organization'))->toBeFalse("$method $path");
        }
    }

    expect(apiSnapshot($world))->toBe($before, 'a refused request changed a row');

    Http::assertNothingSent();
});

it('says of two rows joined across organizations what it says of a row that is not there, to a platform administrator too', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);
    $id = fn (string $key): int => (int) $world[$key]->getKey();

    // A platform administrator may name any organization, so the rules that look a row up
    // through the tenant scope see every row there is. Two rows of different organizations
    // are still not joined, and the refusal keeps the one wording of a row that is not there.
    $calls = [
        ['POST', '/api/v1/customers', ['contact_person' => 'Sneak', 'organization_id' => $id('acme'), 'account_manager_id' => $id('globexAdmin')], 'account_manager_id'],
        ['POST', '/api/v1/departments', ['name' => 'Sneaked', 'organization_id' => $id('acme'), 'parent_id' => $id('globexDepartment')], 'parent_id'],
        ['POST', '/api/v1/support-cases', ['customer_id' => $id('globexCustomer'), 'subject' => 'Sneaked', 'assignee_id' => $id('acmeUser')], 'assignee_id'],
        ['POST', '/api/v1/customers/{acmeCustomer}/devices', ['device_id' => $id('globexDevice')], 'device_id'],
        ['POST', '/api/v1/teams/{acmeTeam}/members', ['user_id' => $id('globexAdmin')], 'user_id'],
        ['POST', '/api/v1/teams/{acmeTeam}/customers', ['customer_id' => $id('globexCustomer')], 'customer_id'],
    ];
    $before = apiSnapshot($world);

    foreach ($calls as [$method, $template, $body, $field]) {
        ApiWorld::call($this, $method, ApiWorld::uri($template, $world), $token, $body)
            ->assertStatus(422)
            ->assertJsonValidationErrors($field)
            ->assertJsonPath("errors.$field", ['That row does not exist in this organization.']);
    }

    expect(apiSnapshot($world))->toBe($before, 'two rows of different organizations were joined');
});

it('shows a platform administrator everything, narrowed to one organization on request', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);

    $all = ApiWorld::call($this, 'GET', '/api/v1/customers', $token)->assertOk();
    expect($all->json('total'))->toBe(2)
        ->and(collect($all->json('data'))->pluck('organization_id')->unique()->count())->toBe(2);

    // By slug and by id.
    foreach (['globex', (string) $world['globex']->getKey()] as $organization) {
        $one = ApiWorld::call($this, 'GET', '/api/v1/customers?organization='.$organization, $token)->assertOk();

        expect($one->json('total'))->toBe(1)->and($one->json('data.0.id'))->toBe($world['globexCustomer']->getKey());
    }

    // A filter that names no organization lists nothing.
    expect(ApiWorld::call($this, 'GET', '/api/v1/customers?organization=nowhere', $token)->json('total'))->toBe(0);

    ApiWorld::call($this, 'GET', '/api/v1/sessions', $token)->assertOk()->assertJsonPath('total', 3);
    ApiWorld::call($this, 'GET', '/api/v1/organizations', $token)->assertOk()->assertJsonPath('total', 4);
    ApiWorld::call($this, 'GET', '/api/v1/departments', $token)->assertOk()->assertJsonPath('total', 2);
});

it('holds a contact of a customer to that customer, its devices and its cases', function () {
    $world = ApiWorld::world();
    // A role of the organization (an account holds a role of its own organization or a system one).
    $role = Role::forceCreate([
        'name' => 'Customer contact', 'organization_id' => $world['acme']->getKey(),
        'permissions' => array_merge(ApiWorld::all(['customer', 'support_case']), ['customer' => 'r', 'support_case' => 'rw']),
    ]);
    $other = Tenancy::customer($world['acme'], 'Bob Acme');

    $contact = User::factory()->make(['username' => 'contact']);
    $contact->forceFill([
        'organization_id' => $world['acme']->getKey(),
        'customer_id' => $world['acmeCustomer']->getKey(),
        'role_id' => $role->getKey(),
    ])->save();
    $token = ApiWorld::token($contact);

    $customers = ApiWorld::call($this, 'GET', '/api/v1/customers', $token)->assertOk();

    expect($customers->json('total'))->toBe(1)->and($customers->json('data.0.id'))->toBe($world['acmeCustomer']->getKey());

    ApiWorld::call($this, 'GET', ApiWorld::uri('/api/v1/customers/{acmeCustomer}', $world), $token)->assertOk();
    ApiWorld::call($this, 'GET', '/api/v1/customers/'.$other->getKey(), $token)->assertStatus(404)->assertJsonPath('code', 404);
    ApiWorld::call($this, 'GET', '/api/v1/customers/'.$other->getKey().'/notes', $token)->assertStatus(404);

    $cases = ApiWorld::call($this, 'GET', '/api/v1/support-cases', $token)->assertOk();
    expect($cases->json('total'))->toBe(1)->and($cases->json('data.0.customer_id'))->toBe($world['acmeCustomer']->getKey());

    ApiWorld::call($this, 'POST', '/api/v1/support-cases', $token, [
        'customer_id' => $other->getKey(), 'subject' => 'Not mine',
    ])->assertStatus(422)->assertJsonValidationErrors('customer_id');

    expect(SupportCase::withoutGlobalScopes()->count())->toBe(2);
});

/**
 * An account filed in no organization at all, in an installation that has several. Saved
 * through the model it would be filed in the default one (DEF-009); written past it is
 * what an installation upgraded from before that still holds. The system "administrator"
 * role holds every area but the is_admin flag: the account is held to nothing, not
 * unrestricted like a platform administrator.
 */
function apiUnfiledAccount(): User
{
    $unfiled = User::factory()->create([
        'username' => 'unfiled', 'role_id' => Role::where('name', SystemRoles::ADMINISTRATOR)->value('id'),
    ]);

    DB::table('users')->where('id', $unfiled->getKey())->update(['organization_id' => null]);

    return $unfiled->fresh();
}

it('keeps an account of no organization, where several are installed, out of every tenant row', function () {
    $world = ApiWorld::world();
    $unfiled = apiUnfiledAccount();
    $token = ApiWorld::token($unfiled);

    expect(OrganizationRegistry::current()->singleId())->toBeNull()->and($unfiled->organization_id)->toBeNull();

    // It lists no tenant row on any list of the API. Its own account is the one row it is
    // shown, its own tokens its own, and the organizations are for platform administrators only.
    $reads = array_filter(ApiWorld::routes(), fn (array $route) => $route[0] === 'GET' && ! str_contains($route[1], '{')
        && ! in_array($route[1], ['/api/v1', '/api/v1/health', '/api/v1/relay-status'], true));

    foreach ($reads as [, $path]) {
        $response = ApiWorld::call($this, 'GET', $path, $token);

        if ($path === '/api/v1/organizations') {
            $response->assertForbidden();
        } elseif ($path === '/api/v1/users') {
            expect($response->assertOk()->json('total'))->toBe(1)
                ->and($response->json('data.0.id'))->toBe($unfiled->getKey());
        } elseif ($path === '/api/v1/tokens') {
            expect($response->assertOk()->json('total'))->toBe(1);
        } else {
            expect($response->assertOk()->json('total'))->toBe(0, $path);
        }
    }

    // Every write but on its own tokens is refused with the one answer, before any row is
    // looked up and whatever the body says. Left through, the tenant hook files what such
    // an account writes outside every organization, where no account's scope finds it.
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();
    $before = apiSnapshot($world);
    $writes = array_filter(ApiWorld::routes(), fn (array $route) => in_array($route[0], ['POST', 'PUT', 'PATCH', 'DELETE'], true)
        && ! str_starts_with($route[1], '/api/v1/tokens') && ! str_starts_with($route[1], '/api/v1/organizations'));

    // The three the tenant hook used to file outside every organization are among them.
    expect(array_column($writes, 1))->toContain('/api/v1/address-books', '/api/v1/user-groups', '/api/v1/device-groups');

    // The three the tenant hook used to file outside every organization, each with the body
    // that was written: the one answer.
    foreach (['/api/v1/address-books', '/api/v1/user-groups', '/api/v1/device-groups'] as $path) {
        ApiWorld::call($this, 'POST', $path, $token, ['name' => 'Nowhere'])
            ->assertStatus(422)
            ->assertJsonPath('errors', ['organization_id' => ['This account belongs to no organization.']], $path);
    }

    // And every other write but on its own tokens: before any row is looked up and whatever
    // the body says.
    foreach ($writes as [$method, $template]) {
        $path = ApiWorld::uri($template, $world);
        $response = ApiWorld::call($this, $method, $path, $token, []);

        expect($response->getStatusCode())->toBe(422, "$method $path")
            ->and($response->json('errors'))->toBe(['organization_id' => ['This account belongs to no organization.']], "$method $path")
            ->and($response->json('data'))->toBeNull("$method $path");
    }

    expect(apiSnapshot($world))->toBe($before, 'an account of no organization wrote a row');

    Http::assertNothingSent();

    // The organizations keep their one answer for every account but a platform administrator.
    foreach ([['POST', '/api/v1/organizations'], ['PUT', '/api/v1/organizations/{id}'], ['DELETE', '/api/v1/organizations/{id}']] as [$method, $template]) {
        ApiWorld::call($this, $method, ApiWorld::uri($template, $world), $token, [])->assertForbidden();
    }

    // Its own tokens are not tenant rows: it creates and revokes them like any account.
    $made = ApiWorld::call($this, 'POST', '/api/v1/tokens', $token, ['name' => 'second', 'permissions' => ApiWorld::all()])
        ->assertCreated()->assertJsonPath('data.status', 'active');

    expect(ApiWorld::call($this, 'GET', '/api/v1/tokens', $token)->assertOk()->json('total'))->toBe(2);

    ApiWorld::call($this, 'DELETE', '/api/v1/tokens/'.$made->json('data.id'), $token)
        ->assertOk()->assertJsonPath('data.status', 'revoked');
});

it('holds an account that nobody filed to the default organization it was filed in, on both sides', function () {
    $world = ApiWorld::world();
    // DEF-009: an account that is not a platform administrator gets an organization when
    // nobody names one. This is the account the installation makes; the one above is written
    // past the model.
    $filed = User::factory()->create([
        'username' => 'filed', 'role_id' => Role::where('name', SystemRoles::ADMINISTRATOR)->value('id'),
    ]);
    $default = OrganizationRegistry::current()->defaultId();
    $token = ApiWorld::token($filed);

    expect($filed->organization_id)->toBe($default);

    // The default organization holds no tenant row of this world: none of Acme's or Globex's is listed...
    foreach (['/api/v1/customers', '/api/v1/departments', '/api/v1/sessions', '/api/v1/address-books', '/api/v1/user-groups', '/api/v1/device-groups'] as $path) {
        expect(ApiWorld::call($this, 'GET', $path, $token)->assertOk()->json('total'))->toBe(0, $path);
    }

    // ...and what it writes lands there, and nowhere else.
    ApiWorld::call($this, 'POST', '/api/v1/departments', $token, ['name' => 'Default desks'])->assertCreated();
    ApiWorld::call($this, 'POST', '/api/v1/address-books', $token, ['name' => 'Default book'])->assertCreated();
    ApiWorld::call($this, 'POST', '/api/v1/user-groups', $token, ['name' => 'Default group'])->assertCreated();
    ApiWorld::call($this, 'POST', '/api/v1/device-groups', $token, ['name' => 'Default floor'])->assertCreated();

    foreach ([
        Department::withoutGlobalScopes()->where('name', 'Default desks'),
        AddressBook::withoutGlobalScopes()->where('name', 'Default book'),
        UserGroup::withoutGlobalScopes()->where('name', 'Default group'),
        DeviceGroup::withoutGlobalScopes()->where('name', 'Default floor'),
    ] as $query) {
        expect((int) $query->value('organization_id'))->toBe($default);
    }

    foreach (['/api/v1/departments', '/api/v1/address-books', '/api/v1/user-groups', '/api/v1/device-groups'] as $path) {
        expect(ApiWorld::call($this, 'GET', $path, $token)->assertOk()->json('total'))->toBe(1, $path);
    }
});

it('lets an account filed in no organization read and write the only organization of an installation that has one', function () {
    // The migration leaves exactly one organization: a test that creates no second one is
    // an installation with a single organization, as the tenancy package's own tests say.
    expect(DB::table('organizations')->count())->toBe(1);

    $only = (int) DB::table('organizations')->value('id');
    $unfiled = apiUnfiledAccount();
    $token = ApiWorld::token($unfiled);
    Tenancy::customer(Organization::query()->sole(), 'Ann Only');

    // There is nobody else's: what the organization holds is this account's to read...
    ApiWorld::call($this, 'GET', '/api/v1/customers', $token)->assertOk()->assertJsonPath('total', 1);

    // ...and to write, there and nowhere else.
    ApiWorld::call($this, 'POST', '/api/v1/departments', $token, ['name' => 'Only desks'])->assertCreated();
    ApiWorld::call($this, 'POST', '/api/v1/address-books', $token, ['name' => 'Only book'])->assertCreated();
    ApiWorld::call($this, 'POST', '/api/v1/user-groups', $token, ['name' => 'Only group'])->assertCreated();
    ApiWorld::call($this, 'POST', '/api/v1/device-groups', $token, ['name' => 'Only floor'])->assertCreated();

    foreach ([
        Department::withoutGlobalScopes()->where('name', 'Only desks'),
        AddressBook::withoutGlobalScopes()->where('name', 'Only book'),
        UserGroup::withoutGlobalScopes()->where('name', 'Only group'),
        DeviceGroup::withoutGlobalScopes()->where('name', 'Only floor'),
    ] as $query) {
        expect((int) $query->value('organization_id'))->toBe($only);
    }

    foreach (['/api/v1/departments', '/api/v1/address-books', '/api/v1/user-groups', '/api/v1/device-groups'] as $path) {
        expect(ApiWorld::call($this, 'GET', $path, $token)->assertOk()->json('total'))->toBe(1, $path);
    }
});
