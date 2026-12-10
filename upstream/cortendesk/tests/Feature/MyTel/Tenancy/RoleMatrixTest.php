<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — roles and the organization boundary
|--------------------------------------------------------------------------
|
| The system roles are the platform's and shared; an organization can add its own.
| Two things are enforced by the code, not by a matrix: the installation-wide
| settings stay closed to an organization-bound account once the installation has
| more than one organization, and the platform-only role is never given to one.
*/

use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Models\Customer;
use App\Support\Permissions;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('seeds the system roles as platform rows with their matrices', function () {
    foreach (SystemRoles::names() as $name) {
        $role = Role::where('name', $name)->first();

        // Equal, not identical: a JSON column on MySQL hands the keys of an object back in its own order.
        expect($role)->not->toBeNull()
            ->and((bool) $role->is_system)->toBeTrue()
            ->and($role->organization_id)->toBeNull()
            ->and($role->permissions)->toEqual(SystemRoles::permissions($name));
    }

    $organizationAdministrator = Role::where('name', SystemRoles::ORGANIZATION_ADMINISTRATOR)->first();

    expect($organizationAdministrator->allows('setting'))->toBeFalse()
        ->and($organizationAdministrator->allows('setting', 'rw'))->toBeFalse()
        ->and($organizationAdministrator->allows('customer', 'rw'))->toBeTrue()
        ->and($organizationAdministrator->allows('webhook', 'rw'))->toBeTrue();

    $auditor = Role::where('name', SystemRoles::READ_ONLY_AUDITOR)->first();

    foreach (Permissions::CONSOLE_RESOURCES as $resource) {
        expect($auditor->levelFor($resource))->toBe(in_array($resource, ['setting', 'token'], true) ? 'none' : 'r');
    }

    expect(Role::where('name', SystemRoles::TECHNICIAN)->first()->levelFor('setting'))->toBe('none');
});

it('never gives an organization administrator the settings area in an installation with several organizations', function () {
    $world = Tenancy::world();

    $role = Role::forceCreate([
        'name' => 'Acme settings',
        'permissions' => ['setting' => 'rw', 'device' => 'rw'],
        'require_two_factor' => false,
        'organization_id' => $world['acme']->id,
    ]);
    $user = Tenancy::user($world['acme'], null, ['role_id' => $role->id]);

    expect($user->fresh()->consoleAllows('device', 'rw'))->toBeTrue()
        ->and($user->consoleAllows('setting'))->toBeFalse()
        ->and($user->consoleAllows('setting', 'rw'))->toBeFalse();

    $this->actingAs($user, 'web');

    $this->get('/settings')->assertRedirect(route('overview'))->assertSessionHas('denied');
    $this->get('/client-downloads')->assertRedirect(route('overview'));
    $this->get('/roles')->assertRedirect(route('overview'));
});

it('answers the settings area by the role matrix in a single-organization installation', function () {
    $role = Role::create(['name' => 'Local settings', 'permissions' => ['setting' => 'rw', 'device' => 'rw'], 'require_two_factor' => false]);
    $user = User::factory()->create(['role_id' => $role->id]);

    expect($user->consoleAllows('setting', 'rw'))->toBeTrue();

    $this->actingAs($user, 'web')->get('/settings')->assertOk();
});

it('never gives the platform-only role to an account of an organization', function () {
    $world = Tenancy::world();
    $super = Role::where('name', SystemRoles::SUPER_ADMINISTRATOR)->first();

    expect(fn () => Tenancy::user($world['acme'], SystemRoles::SUPER_ADMINISTRATOR))
        ->toThrow(ValidationException::class);

    $user = Tenancy::user($world['acme']);
    $user->role_id = $super->id;

    expect(fn () => $user->save())->toThrow(ValidationException::class)
        ->and($user->fresh()->role_id)->toBeNull();
});

it('never lets an account hold a role of another organization', function () {
    $world = Tenancy::world();

    $globexRole = Role::forceCreate([
        'name' => 'Globex only',
        'permissions' => ['device' => 'r'],
        'require_two_factor' => false,
        'organization_id' => $world['globex']->id,
    ]);

    $user = Tenancy::user($world['acme']);
    $user->role_id = $globexRole->id;

    expect(fn () => $user->save())->toThrow(ValidationException::class);

    // The same role on an account of its own organization is fine.
    expect(fn () => Tenancy::user($world['globex'], null, ['role_id' => $globexRole->id]))->not->toThrow(Throwable::class);
});

it('never leaves a row an organization account files outside its own organization', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    $customer = Customer::create(['contact_person' => 'Ann']);
    $device = Tenancy::device();
    $group = DeviceGroup::create(['name' => 'Acme laptops']);

    expect($customer->organization_id)->toBe($world['acme']->id)
        ->and($device->organization_id)->toBe($world['acme']->id)
        ->and($group->organization_id)->toBe($world['acme']->id);

    // Naming another organization: refused, on creation and on update, however the id got in.
    expect(fn () => Customer::create(['contact_person' => 'Gary', 'organization_id' => $world['globex']->id]))
        ->toThrow(AuthorizationException::class);

    $foreign = Customer::withoutGlobalScopes()->find($world['globexCustomer']->id);

    expect(fn () => $foreign->forceFill(['note' => 'edited'])->save())->toThrow(AuthorizationException::class);

    expect(Customer::count())->toBe(2) // The customer the world gave Acme, and Ann.
        ->and($world['globexCustomer']->fresh()->note)->toBeNull();
});

it('leaves an account without a role on the upstream default', function () {
    $user = User::factory()->create();

    foreach (Permissions::LEGACY_USER as $resource => $level) {
        expect($user->consoleAllows($resource, 'rw'))->toBe($level === 'rw');
    }

    expect($user->consoleAllows('customer'))->toBeFalse()
        ->and($user->consoleAllows('support_case', 'rw'))->toBeFalse()
        ->and($user->consoleAllows('webhook'))->toBeFalse();
});

it('keeps a full administrator installation-wide, whatever organization was set on it', function () {
    $world = Tenancy::world();

    $admin = User::forceCreate(['username' => 'second-admin', 'password' => 'secret-password', 'is_admin' => true, 'organization_id' => $world['acme']->id]);

    expect($admin->refresh()->organization_id)->toBeNull()
        ->and($admin->isPlatformAdmin())->toBeTrue()
        ->and($admin->consoleAllows('setting', 'rw'))->toBeTrue();

    // An account that carries both, written straight into the database, is not a platform administrator.
    DB::table('users')->where('id', $admin->id)->update(['organization_id' => $world['globex']->id]);

    expect($admin->fresh()->isPlatformAdmin())->toBeFalse()
        ->and($admin->fresh()->seesAllDevices())->toBeFalse();
});
