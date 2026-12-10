<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — where a device goes, and what disabling an organization does
|--------------------------------------------------------------------------
|
| Heartbeat and sysinfo are tokenless by contract. A device is given its
| organization by the client bearer that arrives with it, else by the account
| that signed in from it, else by the only organization of a single-organization
| installation; in an installation with several, it is the platform's until a
| platform administrator assigns it, which also answers the approval gate.
*/

use App\Livewire\DeviceList;
use App\Models\Device;
use App\Models\Setting;
use App\Models\User;
use App\MyTel\Livewire\Organizations;
use App\MyTel\Models\Customer;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

/** @param  array<string, mixed>  $attributes */
function sysinfoPayload(string $id, array $attributes = []): array
{
    return array_merge([
        'id' => $id,
        'uuid' => 'uuid-'.$id,
        'hostname' => 'host-'.$id,
        'os' => 'windows / Windows 11',
        'username' => 'winuser',
        'version' => '1.4.2',
    ], $attributes);
}

it('joins a device to the organization of the client whose bearer arrives with its registration', function () {
    $world = Tenancy::world();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '730000001'))
        ->postJson('/api/sysinfo', sysinfoPayload('730000001'))->assertOk();

    expect(Device::withTrashed()->where('rustdesk_id', '730000001')->value('organization_id'))
        ->toBe($world['acme']->id);
});

it('joins a device that registered without a bearer to the organization of the account that signed in from it', function () {
    $world = Tenancy::world();
    Tenancy::clientToken($world['globexTech'], '730000002');

    $this->postJson('/api/sysinfo', sysinfoPayload('730000002'))->assertOk();

    expect(Device::withTrashed()->where('rustdesk_id', '730000002')->value('organization_id'))
        ->toBe($world['globex']->id);
});

it('files a device of a single-organization installation into the default organization', function () {
    $organizationId = (int) DB::table('organizations')->value('id');

    $this->postJson('/api/sysinfo', sysinfoPayload('730000003'))->assertOk();
    $this->postJson('/api/heartbeat', ['id' => '730000003', 'uuid' => 'uuid-730000003'])->assertOk();

    expect(DB::table('organizations')->count())->toBe(1)
        ->and(Device::withTrashed()->where('rustdesk_id', '730000003')->value('organization_id'))->toBe($organizationId);
});

it('leaves a device of a multi-organization installation to the platform until it is assigned, and assigning approves it', function () {
    $world = Tenancy::world();
    Setting::put('require_device_approval', '1');

    $this->postJson('/api/sysinfo', sysinfoPayload('730000004'))->assertOk();

    $device = Device::withTrashed()->where('rustdesk_id', '730000004')->first();

    expect($device->organization_id)->toBeNull()
        ->and($device->status)->toBe(Device::STATUS_PENDING);

    // Belongs to no organization, so no organization can see it or approve it on the Devices screen.
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    expect(Device::withTrashed()->count())->toBe(1);

    // The platform administrator names the organization on the Organizations screen; that approves the device.
    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(Organizations::class)
        ->call('select', $world['acme']->id)
        ->call('assignDevice', $device->id)
        ->assertOk()
        ->assertHasNoErrors();

    expect($device->fresh()->organization_id)->toBe($world['acme']->id)
        ->and($device->fresh()->status)->toBe(Device::STATUS_ACTIVE)
        ->and($device->fresh()->trashed())->toBeFalse();
});

it('refuses the client bearer of one organization for a device of another', function () {
    $world = Tenancy::world();

    // The scoped lookup does not see Globex's device, so sysinfo would create a second
    // row for the same RustDesk id: refused before anything is written.
    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000002'))
        ->postJson('/api/sysinfo', sysinfoPayload('710000002', ['hostname' => 'rewritten', 'version' => '9.9.9']))
        ->assertForbidden();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000002'))
        ->postJson('/api/heartbeat', ['id' => '710000002', 'uuid' => 'uuid-710000002'])
        ->assertOk()
        ->assertExactJson(['sysinfo' => 1]);

    // The client bearer of the last request still stands, so the test reads past the scope.
    expect(Device::withoutGlobalScopes()->withTrashed()->where('rustdesk_id', '710000002')->count())->toBe(1);

    $globexDevice = Device::withoutGlobalScopes()->withTrashed()->find($world['globexDevice']->id);

    expect($globexDevice->hostname)->toBe('host-710000002')
        ->and($globexDevice->version)->toBeNull()
        ->and($globexDevice->last_online_at)->toBeNull();
});

it('files a device into the organization of the account it is created for', function () {
    $world = Tenancy::world();

    $device = Tenancy::device(null, '730000020', ['user_id' => $world['globexTech']->id]);

    expect($device->organization_id)->toBe($world['globex']->id);
});

it('refuses an owner from another organization for a device', function () {
    $world = Tenancy::world();

    expect(fn () => $world['acmeDevice']->fresh()->forceFill(['user_id' => $world['globexTech']->id])->save())
        ->toThrow(AuthorizationException::class);

    expect($world['acmeDevice']->fresh()->user_id)->toBeNull();

    // An account of the same organization, or a platform account, may own it.
    $world['acmeDevice']->fresh()->forceFill(['user_id' => $world['acmeTech']->id])->save();

    expect($world['acmeDevice']->fresh()->user_id)->toBe($world['acmeTech']->id);

    $world['acmeDevice']->fresh()->forceFill(['user_id' => Tenancy::admin()->id])->save();

    expect($world['acmeDevice']->fresh()->user_id)->not->toBeNull();
});

it('still answers the heartbeat of its own device to a client bearer of the same organization', function () {
    $world = Tenancy::world();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000001'))
        ->postJson('/api/sysinfo', sysinfoPayload('710000001', ['hostname' => 'renamed', 'version' => '1.4.9']))
        ->assertOk();

    expect($world['acmeDevice']->fresh()->hostname)->toBe('renamed')
        ->and($world['acmeDevice']->fresh()->version)->toBe('1.4.9');
});

it('disables the accounts and devices of an organization with it, and gives them back on enable', function () {
    $world = Tenancy::world();
    $globex = $world['globex']->fresh();
    $token = Tenancy::clientToken($world['globexTech']);
    $manager = Tenancy::user($world['globex'], SystemRoles::ORGANIZATION_ADMINISTRATOR);
    $apiToken = Tenancy::apiToken($manager);

    $globex->update(['is_active' => false]);

    expect($world['globexTech']->fresh()->is_active)->toBeFalse()
        ->and($manager->fresh()->is_active)->toBeFalse()
        ->and($world['globexDevice']->fresh()->trashed())->toBeTrue()
        ->and($world['acmeTech']->fresh()->is_active)->toBeTrue()
        ->and($world['acmeDevice']->fresh()->trashed())->toBeFalse()
        ->and($globex->fresh()->suspension)->toEqual([
            'users' => [$world['globexTech']->id, $manager->id],
            'devices' => [$world['globexDevice']->id],
        ]);

    // The client API and the admin API are closed to its accounts.
    $this->withHeaders(Tenancy::bearer($token))->postJson('/api/currentUser')->assertUnauthorized();
    $this->withHeaders(Tenancy::bearer($apiToken))->getJson('/api/v1/users')->assertUnauthorized();

    // A device in the recycle bin gets no heartbeat answer.
    $this->postJson('/api/heartbeat', ['id' => '710000002', 'uuid' => 'uuid-710000002'])->assertOk()->assertExactJson([]);

    // Nothing can be filed into a disabled organization meanwhile.
    expect(fn () => Customer::create(['contact_person' => 'Late', 'organization_id' => $globex->id]))
        ->toThrow(ValidationException::class);

    $globex->update(['is_active' => true]);

    expect($world['globexTech']->fresh()->is_active)->toBeTrue()
        ->and($manager->fresh()->is_active)->toBeTrue()
        ->and($world['globexDevice']->fresh()->trashed())->toBeFalse()
        ->and($globex->fresh()->suspension)->toBeNull()
        ->and($globex->fresh()->disabled_at)->toBeNull();

    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer($token))->postJson('/api/currentUser')->assertOk();
});

it('keeps an account disabled by hand disabled when its organization is enabled again', function () {
    $world = Tenancy::world();
    $suspended = Tenancy::user($world['globex'], SystemRoles::TECHNICIAN);
    $disabledByHand = Tenancy::user($world['globex'], SystemRoles::TECHNICIAN);
    $disabledByHand->update(['is_active' => false]);

    $world['globex']->update(['is_active' => false]);
    $world['globex']->update(['is_active' => true]);

    expect($suspended->fresh()->is_active)->toBeTrue()
        ->and($disabledByHand->fresh()->is_active)->toBeFalse();
});

it('refuses a device beyond the device limit of its organization, with a message that names the limit', function () {
    $world = Tenancy::world();
    $world['acme']->update(['limits' => ['max_devices' => 1]]);

    // The second organization is not affected, and neither is the one device already there.
    Tenancy::device($world['globex'], '710000099');

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '730000010'))
        ->postJson('/api/sysinfo', sysinfoPayload('730000010'))
        ->assertStatus(422)
        ->assertJsonValidationErrors('organization');

    expect(Device::withTrashed()->where('rustdesk_id', '730000010')->exists())->toBeFalse()
        ->and(Device::withoutGlobalScopes()->count())->toBe(3);

    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000001'))
        ->postJson('/api/heartbeat', ['id' => '710000001', 'uuid' => 'uuid-710000001'])
        ->assertOk()
        ->assertJsonMissingPath('sysinfo');
});
