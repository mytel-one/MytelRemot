<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — the organization baseline, applied again at every start
|--------------------------------------------------------------------------
|
| DatabaseSeeder and DockerSeeder (the one the container entry point runs on every
| start) call OrganizationSeeder. An upgraded installation must come out of it with the
| default organization, its backfill and the system roles, and nothing an administrator
| decided may change.
*/

use App\Models\Device;
use App\Models\DeviceGroup;
use App\MyTel\Tenancy\SystemRoles;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DockerSeeder;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Feature\MyTel\Tenancy\Tenancy;

function runBaseline(): void
{
    (new OrganizationSeeder)->run();
    (new OrganizationSeeder)->run();
}

function defaultOrganizationId(): int
{
    return (int) DB::table('organizations')->where('slug', 'default')->value('id');
}

/** Rows written straight into the tables, the way code that fires no model event leaves them. */
function unfiledRows(): array
{
    $now = now();

    return [
        'account' => DB::table('users')->insertGetId([
            'username' => 'unfiled-account', 'password' => 'secret-password', 'is_admin' => false,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]),
        'administrator' => DB::table('users')->insertGetId([
            'username' => 'unfiled-administrator', 'password' => 'secret-password', 'is_admin' => true,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]),
        'device' => DB::table('devices')->insertGetId([
            'rustdesk_id' => '720000011', 'uuid' => 'u', 'created_at' => $now, 'updated_at' => $now,
        ]),
        'group' => DB::table('device_groups')->insertGetId([
            'name' => 'Unfiled group', 'created_at' => $now, 'updated_at' => $now,
        ]),
        'role' => DB::table('roles')->insertGetId([
            'name' => 'Unfiled role', 'permissions' => '{}', 'require_two_factor' => false, 'is_system' => false,
            'created_at' => $now, 'updated_at' => $now,
        ]),
    ];
}

it('restores the baseline at every start and changes nothing the administrator decided', function () {
    $rows = unfiledRows();

    // What an administrator decided: the name and limits of the default organization, a
    // system role tuned to the organization's needs, and a system role done away with.
    DB::table('organizations')->where('slug', 'default')->update([
        'name' => 'Our company',
        'limits' => json_encode(['max_users' => 7]),
        'labels' => json_encode(['pilot']),
    ]);
    DB::table('roles')->where('name', SystemRoles::TECHNICIAN)->update([
        'description' => 'Tuned by hand',
        'permissions' => json_encode(['device' => 'r']),
    ]);
    DB::table('roles')->where('name', SystemRoles::CUSTOMER)->delete();

    runBaseline();

    $default = DB::table('organizations')->where('slug', 'default')->first();

    // The JSON columns are compared decoded: MySQL stores a JSON column in its own spelling
    // (a space after the colon) and MariaDB keeps the text as it was written.
    expect($default->name)->toBe('Our company')
        ->and(json_decode((string) $default->limits, true))->toBe(['max_users' => 7])
        ->and(json_decode((string) $default->labels, true))->toBe(['pilot'])
        ->and(DB::table('organizations')->count())->toBe(1)
        // The system role that was deleted is back; the one that was tuned is as it was left.
        ->and(DB::table('roles')->where('is_system', true)->count())->toBe(count(SystemRoles::names()))
        ->and(DB::table('roles')->where('name', SystemRoles::TECHNICIAN)->value('description'))->toBe('Tuned by hand')
        ->and(json_decode((string) DB::table('roles')->where('name', SystemRoles::TECHNICIAN)->value('permissions'), true))->toBe(['device' => 'r'])
        // Rows that belonged to no organization are filed into the only one there is.
        ->and(DB::table('users')->where('id', $rows['account'])->value('organization_id'))->toBe($default->id)
        ->and(DB::table('devices')->where('id', $rows['device'])->value('organization_id'))->toBe($default->id)
        ->and(DB::table('device_groups')->where('id', $rows['group'])->value('organization_id'))->toBe($default->id)
        ->and(DB::table('roles')->where('id', $rows['role'])->value('organization_id'))->toBe($default->id)
        // A platform administrator and the system roles stay outside every organization.
        ->and(DB::table('users')->where('id', $rows['administrator'])->value('organization_id'))->toBeNull()
        ->and(DB::table('roles')->where('is_system', true)->whereNotNull('organization_id')->count())->toBe(0);
});

it('creates the default organization again when it is gone, and files what belongs to none', function () {
    $rows = unfiledRows();

    DB::table('organizations')->where('slug', 'default')->delete();

    runBaseline();

    $default = DB::table('organizations')->where('slug', 'default')->first();

    expect($default)->not->toBeNull()
        ->and(DB::table('organizations')->count())->toBe(1)
        ->and(DB::table('users')->where('id', $rows['account'])->value('organization_id'))->toBe($default->id)
        ->and(DB::table('users')->where('id', $rows['administrator'])->value('organization_id'))->toBeNull();
});

it('moves nothing in an installation with several organizations', function () {
    $world = Tenancy::world();
    $rows = unfiledRows();
    $unfiledDevice = Tenancy::device();
    $customRoleId = DB::table('roles')->insertGetId([
        'name' => 'Acme desk', 'permissions' => '{}', 'require_two_factor' => false, 'is_system' => false,
        'organization_id' => $world['acme']->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('roles')->where('name', SystemRoles::TECHNICIAN)->update(['permissions' => json_encode(['device' => 'r'])]);
    DB::table('roles')->where('name', SystemRoles::READ_ONLY_AUDITOR)->delete();

    runBaseline();

    // An account or a device that belongs to no organization is the platform's here, until
    // a platform administrator files it: the baseline leaves it where it is.
    expect(DB::table('organizations')->count())->toBe(3)
        ->and(DB::table('users')->where('id', $rows['account'])->value('organization_id'))->toBeNull()
        ->and(DB::table('devices')->where('id', $rows['device'])->value('organization_id'))->toBeNull()
        ->and(DB::table('device_groups')->where('id', $rows['group'])->value('organization_id'))->toBeNull()
        ->and(DB::table('roles')->where('id', $rows['role'])->value('organization_id'))->toBeNull()
        ->and(DB::table('devices')->where('id', $unfiledDevice->id)->value('organization_id'))->toBeNull()
        // Nothing filed anywhere moved.
        ->and(DB::table('devices')->where('id', $world['acmeDevice']->id)->value('organization_id'))->toBe($world['acme']->id)
        ->and(DB::table('users')->where('id', $world['globexTech']->id)->value('organization_id'))->toBe($world['globex']->id)
        ->and(DB::table('roles')->where('id', $customRoleId)->value('organization_id'))->toBe($world['acme']->id)
        // And the system roles are still the platform's, tuned as left, the missing one back.
        ->and(DB::table('roles')->where('is_system', true)->whereNotNull('organization_id')->count())->toBe(0)
        ->and(json_decode((string) DB::table('roles')->where('name', SystemRoles::TECHNICIAN)->value('permissions'), true))->toBe(['device' => 'r'])
        ->and(DB::table('roles')->where('name', SystemRoles::READ_ONLY_AUDITOR)->exists())->toBeTrue();
});

it('applies the baseline on every start of the container, through the seeder its entry point runs', function () {
    $rows = unfiledRows();

    DB::table('roles')->where('name', SystemRoles::TECHNICIAN)->delete();

    $this->seed(DockerSeeder::class);
    $this->seed(DockerSeeder::class);

    expect(DB::table('organizations')->count())->toBe(1)
        ->and(DB::table('roles')->where('name', SystemRoles::TECHNICIAN)->exists())->toBeTrue()
        ->and(DB::table('users')->where('id', $rows['account'])->value('organization_id'))->toBe(defaultOrganizationId())
        ->and(DB::table('users')->where('id', $rows['administrator'])->value('organization_id'))->toBeNull();
});

it('files the sample rows of the demo seeder, which fire no model event, into the only organization', function () {
    $this->seed(DatabaseSeeder::class);

    $organizationId = defaultOrganizationId();

    expect(Device::withoutGlobalScopes()->count())->toBe(8)
        ->and(Device::withoutGlobalScopes()->whereNull('organization_id')->count())->toBe(0)
        ->and(DeviceGroup::withoutGlobalScopes()->count())->toBe(3)
        ->and(DeviceGroup::withoutGlobalScopes()->where('organization_id', '!=', $organizationId)->count())->toBe(0)
        ->and(DB::table('roles')->where('is_system', true)->count())->toBe(count(SystemRoles::names()));
});
