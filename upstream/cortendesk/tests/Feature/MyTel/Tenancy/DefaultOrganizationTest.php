<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — the default organization and single-organization installations
|--------------------------------------------------------------------------
|
| The migration leaves exactly one organization, so a test that creates no second
| one is a single-organization installation: nothing is asked of anybody, and the
| upstream screens, which know nothing of organizations, keep working unchanged.
*/

use App\Models\AddressBook;
use App\Models\AuditConnection;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Models\Customer;
use App\MyTel\Models\Organization;
use App\MyTel\Tenancy\DefaultOrganization;
use App\MyTel\Tenancy\SystemRoles;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('creates one default organization and moves every existing row into it', function () {
    $defaultId = DB::table('organizations')->where('slug', 'default')->value('id');

    // What an installation looks like the moment the tenant columns exist.
    $legacyUser = DB::table('users')->insertGetId([
        'username' => 'legacy-user', 'name' => 'Legacy', 'password' => 'secret-password',
        'is_admin' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $legacyAdmin = DB::table('users')->insertGetId([
        'username' => 'legacy-admin', 'name' => 'Legacy Admin', 'password' => 'secret-password',
        'is_admin' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $legacyDevice = DB::table('devices')->insertGetId([
        'rustdesk_id' => '720000001', 'uuid' => 'u', 'organization_id' => null, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $legacyGroup = DB::table('device_groups')->insertGetId([
        'name' => 'Legacy', 'organization_id' => null, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $organizationId = DefaultOrganization::ensure();
    DefaultOrganization::assignLegacyRows($organizationId);

    expect($organizationId)->toBe((int) $defaultId)
        ->and(DB::table('organizations')->count())->toBe(1)
        ->and(DB::table('users')->where('id', $legacyUser)->value('organization_id'))->toBe($organizationId)
        ->and(DB::table('devices')->where('id', $legacyDevice)->value('organization_id'))->toBe($organizationId)
        ->and(DB::table('device_groups')->where('id', $legacyGroup)->value('organization_id'))->toBe($organizationId)
        // A full administrator is installation-wide and stays outside every organization.
        ->and(DB::table('users')->where('id', $legacyAdmin)->value('organization_id'))->toBeNull();

    // Running it again, as the seeder does after every upgrade, changes nothing.
    DefaultOrganization::assignLegacyRows(DefaultOrganization::ensure());

    expect(DB::table('organizations')->count())->toBe(1);
});

it('is idempotent: the seeder adds nothing to an installation that already has the baseline', function () {
    (new OrganizationSeeder)->run();

    expect(DB::table('organizations')->count())->toBe(1)
        ->and(DB::table('roles')->where('is_system', true)->count())->toBe(count(SystemRoles::names()));
});

it('files every new row of a single-organization installation into its only organization', function () {
    expect(DB::table('organizations')->count())->toBe(1);
    $organizationId = (int) DB::table('organizations')->value('id');

    $user = User::factory()->create();
    $platform = Tenancy::admin();

    $this->actingAs($platform, 'web');

    $device = Tenancy::device();
    $group = DeviceGroup::create(['name' => 'Office']);
    $book = AddressBook::create(['name' => 'Shared', 'owner_user_id' => $user->id, 'is_personal' => false]);

    expect($user->refresh()->organization_id)->toBe($organizationId)
        ->and($device->organization_id)->toBe($organizationId)
        ->and($group->organization_id)->toBe($organizationId)
        ->and($book->organization_id)->toBe($organizationId)
        ->and($platform->refresh()->organization_id)->toBeNull();
});

it('keeps a single-organization installation working for an account filed in no organization', function () {
    $role = Role::create(['name' => 'Settings desk', 'permissions' => ['setting' => 'rw', 'user' => 'rw'], 'require_two_factor' => false]);
    $user = User::factory()->create(['role_id' => $role->id]);
    $platform = Tenancy::admin();

    DB::table('users')->where('id', $user->id)->update(['organization_id' => null]);

    // One tenant: the settings area answers by the role matrix, as it always has,
    // and the account list is the whole installation's.
    $this->actingAs($user->fresh(), 'web')->get('/settings')->assertOk();

    expect($user->fresh()->consoleAllows('setting', 'rw'))->toBeTrue()
        ->and(User::pluck('id'))->toContain($platform->id, $user->id);
});

it('keeps a log row whose device is gone, never registered or never filed with the only organization', function () {
    $technician = Tenancy::user(Organization::query()->sole(), SystemRoles::TECHNICIAN);

    // Filed in no organization, the way a row written past the model would be.
    $unfiled = Tenancy::device();

    DB::table('devices')->where('id', $unfiled->id)->update(['organization_id' => null]);

    foreach (['719000777', $unfiled->rustdesk_id, '719000888'] as $n => $id) {
        AuditConnection::create(['action' => 'new', 'conn_id' => $n + 1, 'rustdesk_id' => $id, 'uuid' => 'u'.$n]);
    }

    $this->actingAs($technician, 'web');

    // With one organization installed there is nobody else's such a row could be.
    expect(AuditConnection::pluck('rustdesk_id')->sort()->values()->all())
        ->toBe(collect(['719000777', $unfiled->rustdesk_id, '719000888'])->sort()->values()->all());
});

it('keeps a single-organization installation working for a role that manages settings', function () {
    $role = Role::create(['name' => 'Settings managers', 'permissions' => ['setting' => 'rw', 'audit' => 'rw'], 'require_two_factor' => false]);
    $user = User::factory()->create(['role_id' => $role->id]);

    $this->actingAs($user, 'web');

    $this->get('/settings')->assertOk();
    $this->get('/logs/logins')->assertOk();
    $this->get('/logs/console')->assertOk();
});

it('keeps the rows that belong to no organization in a multi-organization installation to the platform', function () {
    $world = Tenancy::world();

    $unassigned = Tenancy::device();

    expect($unassigned->organization_id)->toBeNull();

    $this->actingAs($world['acmeTech'], 'web');

    expect(Device::pluck('rustdesk_id')->all())->toBe(['710000001']);

    // An account filed in no organization at all, in an installation with several,
    // belongs to none of them: it sees no tenant row.
    DB::table('users')->where('id', $world['acmeTech']->id)->update(['organization_id' => null]);

    $this->actingAs($world['acmeTech']->fresh(), 'web');

    expect(Device::count())->toBe(0)
        ->and(Customer::count())->toBe(0)
        ->and(User::count())->toBe(1);

    $this->actingAs(Tenancy::admin(), 'web');

    expect(Device::count())->toBe(3);
});
