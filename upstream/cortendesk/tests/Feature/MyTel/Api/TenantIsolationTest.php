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
| sees everything.
*/

use App\Models\AddressBook;
use App\Models\AddressBookEntry;
use App\Models\AddressBookRule;
use App\Models\Device;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Models\Customer;
use App\MyTel\Models\CustomerNote;
use App\MyTel\Models\Department;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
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

    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();

    $calls = [
        ['POST', '/api/v1/departments', ['name' => 'Sneaked', 'organization_id' => $id('globex')], 403],
        ['POST', '/api/v1/departments', ['name' => 'Sneaked', 'parent_id' => $id('globexDepartment')], 422],
        ['PUT', '/api/v1/departments/{acmeDepartment}', ['organization_id' => $id('globex')], 422],
        ['POST', '/api/v1/teams', ['name' => 'Sneaked', 'organization_id' => $id('globex')], 403],
        ['POST', '/api/v1/customers', ['contact_person' => 'Sneak', 'organization_id' => $id('globex')], 403],
        ['POST', '/api/v1/customers', ['contact_person' => 'Sneak', 'account_manager_id' => $id('globexAdmin')], 422],
        ['POST', '/api/v1/support-cases', ['customer_id' => $id('globexCustomer'), 'subject' => 'Sneaked'], 422],
        ['POST', '/api/v1/support-cases', ['customer_id' => $id('acmeCustomer'), 'subject' => 'Sneaked', 'assignee_id' => $id('globexAdmin')], 422],
        ['POST', '/api/v1/webhooks', ['name' => 'Sneaked', 'url' => 'http://127.0.0.1:9999/hook', 'events' => ['support_case.created'], 'organization_id' => $id('globex')], 403],
        ['POST', '/api/v1/teams/{acmeTeam}/members', ['user_id' => $id('globexAdmin')], 422],
        ['POST', '/api/v1/teams/{acmeTeam}/customers', ['customer_id' => $id('globexCustomer')], 422],
        ['POST', '/api/v1/customers/{acmeCustomer}/devices', ['device_id' => $id('globexDevice')], 422],
        ['POST', '/api/v1/address-books', ['name' => 'Sneaked', 'owner_user_id' => $id('globexAdmin')], 422],
        ['POST', '/api/v1/address-books/{acmeBook}/rules', ['subject_type' => 'user', 'subject_id' => $id('globexAdmin'), 'permission' => AddressBookRule::PERM_READ], 422],
        ['POST', '/api/v1/devices/{acmeDevice}/assign', ['user_id' => $id('globexAdmin')], 404],
        ['POST', '/api/v1/devices/{acmeDevice}/assign', ['device_group_id' => $id('globexDeviceGroup')], 404],
        ['POST', '/api/v1/invitations', ['email' => 'sneak@example.com', 'username' => 'sneak', 'organization_id' => $id('globex')], 403],
    ];
    $before = apiSnapshot($world);

    foreach ($calls as [$method, $template, $body, $status]) {
        $path = ApiWorld::uri($template, $world);
        $response = ApiWorld::call($this, $method, $path, $token, $body);

        expect($response->getStatusCode())->toBe($status, "$method $path")
            ->and($response->json('code'))->toBe($status, "$method $path")
            ->and($response->json('data'))->toBeNull("$method $path wrote something back");
    }

    expect(apiSnapshot($world))->toBe($before, 'a refused request changed a row');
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

it('keeps an account of no organization, where several are installed, out of every tenant row', function () {
    $world = ApiWorld::world();
    // The system "administrator" role holds everything but the is_admin flag, so this account
    // belongs to no organization wherever several are installed.
    $unfiled = User::factory()->create([
        'username' => 'unfiled', 'role_id' => Role::where('name', SystemRoles::ADMINISTRATOR)->value('id'),
    ]);

    foreach (['/api/v1/customers', '/api/v1/departments', '/api/v1/sessions'] as $path) {
        expect(ApiWorld::call($this, 'GET', $path, ApiWorld::token($unfiled))->json('total'))->toBe(0, $path);
    }

    ApiWorld::call($this, 'POST', '/api/v1/departments', ApiWorld::token($unfiled), ['name' => 'Nowhere'])
        ->assertStatus(422)->assertJsonValidationErrors('organization_id');
});
