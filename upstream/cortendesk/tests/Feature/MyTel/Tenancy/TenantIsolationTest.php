<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — tenant isolation
|--------------------------------------------------------------------------
|
| An account that belongs to an organization is held to it on every tenant-owned
| model and on every surface: the console pages, Livewire calls, the RustDesk
| client API and the admin automation API. A platform administrator sees it all.
| The rows of each organization are reachable through the upstream grants in
| both directions here (Tenancy::world), so nothing hidden can be the grants' doing.
*/

use App\Livewire\ConnectionLog;
use App\Models\AuditConnection;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Livewire\Customers;
use App\MyTel\Livewire\Departments;
use App\MyTel\Livewire\Organizations;
use App\MyTel\Livewire\SupportCases;
use App\MyTel\Livewire\Teams;
use App\MyTel\Livewire\Webhooks;
use App\MyTel\Models\Customer;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
use App\MyTel\Tenancy\SystemRoles;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('shows an organization account only the rows of its own organization', function () {
    $world = Tenancy::world();
    $platform = Tenancy::admin();

    $this->actingAs($world['acmeTech'], 'web');

    expect(User::pluck('users.id')->all())->toBe([$world['acmeTech']->id])
        ->and(Device::pluck('rustdesk_id')->all())->toBe(['710000001'])
        ->and(Customer::pluck('contact_person')->all())->toBe(['Ann Acme'])
        ->and(Role::query()->where('is_system', false)->count())->toBe(0)
        ->and($world['globexDevice']->fresh()->organization_id)->toBe($world['globex']->id);

    $this->actingAs($platform, 'web');

    expect(User::count())->toBe(3)
        ->and(Device::count())->toBe(2)
        ->and(Customer::count())->toBe(2);
});

it('keeps the MyTel pages of an organization free of the rows of every other one', function () {
    $world = Tenancy::world();

    $this->actingAs($world['acmeTech'], 'web')->get('/customers')->assertOk();

    // The Acme technician holds `customer: r` only: it sees its own customer and nothing else.
    Livewire::test(Customers::class)
        ->assertSee('Ann Acme')
        ->assertDontSee('Gary Globex');

    // Departments and webhooks need their own area, whichever organization asks.
    Livewire::test(Departments::class)->assertForbidden();
    Livewire::test(Webhooks::class)->assertForbidden();
});

it('rejects a Livewire call that names a row of another organization', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::SUPPORT_MANAGER);

    $this->actingAs($manager, 'web');

    Livewire::test(Customers::class)->call('select', $world['globexCustomer']->id)->assertStatus(404);
    Livewire::test(Customers::class)->call('edit', $world['globexCustomer']->id)->assertStatus(404);
    Livewire::test(Customers::class)->call('toggleActive', $world['globexCustomer']->id)->assertStatus(404);
    Livewire::test(Customers::class)->call('delete', $world['globexCustomer']->id)->assertStatus(404);

    // A device of Globex is not an id the Acme manager may attach, picked directly or by hand.
    Livewire::test(Customers::class)
        ->call('select', $world['acmeCustomer']->id)
        ->call('attachDevice', $world['globexDevice']->id)
        ->assertStatus(404);

    expect($world['globexCustomer']->fresh()->is_active)->toBeTrue()
        ->and($world['globexCustomer']->fresh()->devices()->count())->toBe(0);

    // The Organizations screen is the platform's: an organization account cannot open it.
    Livewire::test(Organizations::class)->assertForbidden();

    // A page state got legitimately by a platform administrator does not let one drive it:
    // the method itself asks who is calling.
    $this->actingAs(Tenancy::admin(), 'web');

    $page = Livewire::test(Organizations::class)->assertOk();

    app('auth')->forgetGuards();
    $this->actingAs($manager, 'web');

    $page->call('create')->assertForbidden();

    expect($world['acme']->fresh()->name)->toBe('Acme');
});

it('ignores the organization an organization-bound account posts, and files into its own', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(Teams::class)
        ->set('name', 'Escalation')
        ->set('organization', (string) $world['globex']->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Team::count())->toBe(1)
        ->and(Team::value('organization_id'))->toBe($world['acme']->id);
});

it('answers the RustDesk client API with the rows of the organization alone', function () {
    $world = Tenancy::world();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))
        ->getJson('/api/peers')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', '710000001');

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))
        ->getJson('/api/device-group/accessible')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Acme desks');

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))
        ->getJson('/api/users')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', $world['acmeTech']->username);

    // The shared books on offer, and the books reachable by their guid.
    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))
        ->postJson('/api/ab/shared/profiles')->assertOk()
        ->assertDontSee('Globex book');

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))
        ->postJson('/api/ab/peers?ab='.$world['globexBook']->guid)
        ->assertJsonPath('error', 'Address book not found');

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))
        ->postJson('/api/ab/peers?ab='.$world['acmeBook']->guid)
        ->assertOk()
        ->assertJsonMissingPath('error');
});

it('answers the admin automation API with the rows of the organization that issued the token', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);
    $token = Tenancy::apiToken($manager);

    $this->withHeaders(Tenancy::bearer($token))->getJson('/api/v1/users')->assertOk()
        ->assertJsonCount(2, 'data');

    $this->withHeaders(Tenancy::bearer($token))->getJson('/api/v1/devices')->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.rustdesk_id', '710000001');

    $this->withHeaders(Tenancy::bearer($token))->getJson('/api/v1/device-groups')->assertOk()
        ->assertJsonPath('total', 1);

    // A row of Globex named by id: not found, and untouched by the mutation.
    $this->withHeaders(Tenancy::bearer($token))->getJson('/api/v1/devices/'.$world['globexDevice']->id)->assertNotFound();
    $this->withHeaders(Tenancy::bearer($token))->postJson('/api/v1/devices/'.$world['globexDevice']->id.'/disable')->assertNotFound();
    $this->withHeaders(Tenancy::bearer($token))->deleteJson('/api/v1/devices/'.$world['globexDevice']->id)->assertNotFound();

    expect($world['globexDevice']->fresh()->deleted_at)->toBeNull();
});

it('shows a platform administrator every organization on every surface', function () {
    $world = Tenancy::world();
    $platform = Tenancy::admin();
    $token = Tenancy::apiToken($platform);

    $this->actingAs($platform, 'web')->get('/customers')->assertOk();

    expect(User::count())->toBe(3)->and(Device::count())->toBe(2);

    Livewire::test(Organizations::class)
        ->assertSee('Acme')
        ->assertSee('Globex');

    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer($token))->getJson('/api/v1/users')->assertOk()
        ->assertJsonPath('total', 3);

    $this->withHeaders(Tenancy::clientHeaders($platform))->getJson('/api/peers')->assertOk()
        ->assertJsonCount(2, 'data');
});

it('keeps the audit logs of an organization to the devices and accounts of that organization', function () {
    $world = Tenancy::world();
    $platform = Tenancy::admin();

    foreach (['710000001', '710000002'] as $n => $id) {
        AuditConnection::create(['action' => 'new', 'conn_id' => $n + 1, 'rustdesk_id' => $id, 'uuid' => 'u'.$n]);
    }

    // A row whose device was never registered belongs to nobody: the platform's here.
    AuditConnection::create(['action' => 'new', 'conn_id' => 3, 'rustdesk_id' => '719099999', 'uuid' => 'u9']);

    foreach ([$world['acmeTech'], $world['globexTech'], $platform] as $user) {
        LoginLog::forceCreate(['user_id' => $user->id, 'username' => $user->username, 'successful' => true]);
        ConsoleAudit::forceCreate(['user_id' => $user->id, 'username' => $user->username, 'action' => 'user.update', 'summary' => 'Changed an account']);
    }

    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);
    $token = Tenancy::apiToken($manager, ['audit' => 'r'] + Tenancy::apiPermissions());

    $this->actingAs($manager, 'web');

    // The scope registry is cleared each time an application boots, so it only holds here
    // because the registration follows every boot of a tenant-owned model.
    expect(AuditConnection::pluck('rustdesk_id')->all())->toBe(['710000001'])
        ->and(LoginLog::pluck('user_id')->all())->toBe([$world['acmeTech']->id])
        ->and(ConsoleAudit::pluck('user_id')->all())->toBe([$world['acmeTech']->id]);

    // The log screen adds a rule of its own, the devices the account may open, so the Acme
    // technician stands in: both device groups are granted to them, and only the tenant
    // filter can keep the row of Globex away.
    $this->actingAs($world['acmeTech'], 'web');

    Livewire::test(ConnectionLog::class)->assertOk()->assertSee('710000001')->assertDontSee('710000002');

    // The admin API answers the token of an organization the same way.
    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer($token))->getJson('/api/v1/audits/conn')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rustdesk_id', '710000001');

    // A platform administrator gets the whole installation's, the row that belongs to nobody included.
    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer(Tenancy::apiToken($platform)))->getJson('/api/v1/audits/conn')->assertOk()
        ->assertJsonCount(3, 'data');
});

it('opens every MyTel page only to an account that holds its area', function (string $uri, string $role) {
    $world = Tenancy::world();
    $user = $role === '' ? Tenancy::user($world['acme']) : Tenancy::user($world['acme'], $role);

    $this->actingAs($user, 'web')->get($uri)->assertRedirect(route('overview'))->assertSessionHas('denied');
})->with([
    'organizations need the platform' => ['/organizations', SystemRoles::ORGANIZATION_ADMINISTRATOR],
    'customers need the area' => ['/customers', ''],
    'support cases need the area' => ['/support-cases', ''],
    'teams need the area' => ['/teams', ''],
    'departments need the area' => ['/departments', ''],
    'webhooks need the area' => ['/webhooks', ''],
]);

it('lets an account with the area open its page, and nothing more', function (string $uri, string $role, string $component) {
    $world = Tenancy::world();
    $user = Tenancy::user($world['acme'], $role);

    $this->actingAs($user, 'web')->get($uri)->assertOk();

    // Read-only: every mutating call is refused inside the component, route or no route.
    Livewire::test($component)->call('create')->assertForbidden();
})->with([
    'auditor on customers' => ['/customers', SystemRoles::READ_ONLY_AUDITOR, Customers::class],
    'auditor on cases' => ['/support-cases', SystemRoles::READ_ONLY_AUDITOR, SupportCases::class],
    'auditor on teams' => ['/teams', SystemRoles::READ_ONLY_AUDITOR, Teams::class],
    'auditor on departments' => ['/departments', SystemRoles::READ_ONLY_AUDITOR, Departments::class],
    'auditor on webhooks' => ['/webhooks', SystemRoles::READ_ONLY_AUDITOR, Webhooks::class],
]);
