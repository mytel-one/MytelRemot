<?php

/*
|--------------------------------------------------------------------------
| DEF-010 — a client token and the organization of its device
|--------------------------------------------------------------------------
|
| A device that registers with a client token of a signed-in account lands in that
| account's organization: through the bearer that arrives with the registration, through
| the sign-in itself (password or single sign-on), through a device API token, and through
| the token that was issued from it before it registered.
|
| The other direction, both ways: a token of one organization's account never moves a
| device of another organization into it, out of it, or anywhere else.
*/

use App\Models\ClientToken;
use App\Models\Device;
use App\Models\Setting;
use App\MyTel\Models\Customer;
use App\MyTel\Tenancy\SystemRoles;
use Database\Factories\UserFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Feature\MyTel\Tenancy\Tenancy;

/** The body of a RustDesk client's password sign-in from the given device. @return array<string, mixed> */
function clientSignIn(string $id, string $uuid = ''): array
{
    return [
        'username' => '',
        'password' => UserFactory::PASSWORD,
        'id' => $id,
        'uuid' => $uuid,
        'deviceInfo' => ['os' => 'Windows 11', 'name' => 'Desk', 'type' => 'client'],
    ];
}

/** @param  array<string, mixed>  $overrides */
function enrollmentPayload(string $id, array $overrides = []): array
{
    return array_merge([
        'id' => $id,
        'uuid' => 'uuid-'.$id,
        'hostname' => 'host-'.$id,
        'os' => 'windows / Windows 11',
        'username' => 'winuser',
        'version' => '1.4.2',
    ], $overrides);
}

function readDevice(string $id): Device
{
    return Device::withoutGlobalScopes()->withTrashed()->where('rustdesk_id', $id)->firstOrFail();
}

// --- Where a device goes ----------------------------------------------------------

it('registers the device a client signs in from in the organization of the signing-in account', function () {
    $world = Tenancy::world();

    $this->postJson('/api/login', ['username' => $world['acmeTech']->username] + clientSignIn('730000101'))
        ->assertOk()
        ->assertJsonMissingPath('error');

    expect(readDevice('730000101')->organization_id)->toBe($world['acme']->id);
});

it('gives a pending device that belongs to no organization the organization of the account whose sign-in approves it', function () {
    $world = Tenancy::world();
    Setting::put('require_device_approval', '1');
    Setting::put('auto_approve_signed_in', '1');

    $this->postJson('/api/sysinfo', enrollmentPayload('730000106'))->assertOk();

    expect(readDevice('730000106')->organization_id)->toBeNull()
        ->and(readDevice('730000106')->status)->toBe(Device::STATUS_PENDING);

    $this->postJson('/api/login', ['username' => $world['acmeTech']->username] + clientSignIn('730000106', 'uuid-730000106'))
        ->assertOk()
        ->assertJsonMissingPath('error');

    expect(readDevice('730000106')->organization_id)->toBe($world['acme']->id)
        ->and(readDevice('730000106')->status)->toBe(Device::STATUS_ACTIVE)
        ->and(readDevice('730000106')->user_id)->toBe($world['acmeTech']->id);
});

it('registers a device the --assign call names in the organization that issued the API token', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer(Tenancy::apiToken($manager)))
        ->postJson('/api/devices/cli', ['id' => '730000107', 'uuid' => 'uuid-730000107', 'note' => 'Enrolled by script'])
        ->assertOk();

    expect(readDevice('730000107')->organization_id)->toBe($world['acme']->id);
});

// --- A token of another organization's account moves nothing -----------------------

it('approves nothing and owns nothing when a client of one organization signs in with the id of another organization\'s pending device', function () {
    $world = Tenancy::world();
    Setting::put('require_device_approval', '1');
    Setting::put('auto_approve_signed_in', '1');

    $owned = Tenancy::device($world['globex'], '730000102', ['status' => Device::STATUS_PENDING, 'user_id' => $world['globexTech']->id]);
    $unowned = Tenancy::device($world['globex'], '730000108', ['status' => Device::STATUS_PENDING]);

    foreach (['730000102', '730000108'] as $id) {
        $this->postJson('/api/login', ['username' => $world['acmeTech']->username] + clientSignIn($id, 'uuid-'.$id))
            ->assertForbidden();
    }

    foreach ([$owned, $unowned] as $device) {
        expect($device->fresh()->status)->toBe(Device::STATUS_PENDING)
            ->and($device->fresh()->organization_id)->toBe($world['globex']->id)
            ->and($device->fresh()->user_id)->toBe($device->user_id);
    }
});

it('leaves a device of another organization to it when a client of one organization signs in with its id', function () {
    $world = Tenancy::world();

    $this->postJson('/api/login', ['username' => $world['acmeTech']->username] + clientSignIn('710000002', 'uuid-710000002'))
        ->assertOk();

    $globexDevice = readDevice('710000002');

    expect($globexDevice->organization_id)->toBe($world['globex']->id)
        ->and($globexDevice->user_id)->toBeNull()
        ->and($globexDevice->hostname)->toBe('host-710000002');

    // The token that sign-in issued names Globex's device; it changes nothing through
    // the two endpoints that read a bearer without a session.
    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000002'))
        ->postJson('/api/sysinfo', enrollmentPayload('710000002', ['hostname' => 'rewritten']))
        ->assertForbidden();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000002'))
        ->postJson('/api/heartbeat', ['id' => '710000002', 'uuid' => 'uuid-710000002'])
        ->assertOk();

    expect(readDevice('710000002')->organization_id)->toBe($world['globex']->id)
        ->and(readDevice('710000002')->hostname)->toBe('host-710000002')
        ->and(readDevice('710000002')->last_online_at)->toBeNull();
});

it('lets a token issued to another machine for a device id say nothing about where that device goes', function () {
    $world = Tenancy::world();

    // A client names its own id at sign-in, so this token was issued to another machine.
    ClientToken::issue($world['acmeTech'], ['id' => '730000105', 'uuid' => 'b3RoZXItbWFjaGluZQ==']);

    $this->postJson('/api/sysinfo', enrollmentPayload('730000105'))->assertOk();

    expect(readDevice('730000105')->organization_id)->toBeNull();
});

it('follows the token issued to the machine itself, not a later one issued elsewhere for the same id', function () {
    $world = Tenancy::world();

    ClientToken::issue($world['globexTech'], ['id' => '730000103', 'uuid' => 'uuid-730000103']);
    ClientToken::issue($world['acmeTech'], ['id' => '730000103', 'uuid' => 'b3RoZXItbWFjaGluZQ==']);

    $this->postJson('/api/sysinfo', enrollmentPayload('730000103'))->assertOk();

    expect(readDevice('730000103')->organization_id)->toBe($world['globex']->id);

    // The same token for the same machine, with nothing in the way: it decides.
    ClientToken::issue($world['acmeTech'], ['id' => '730000104', 'uuid' => 'uuid-730000104']);

    $this->postJson('/api/sysinfo', enrollmentPayload('730000104'))->assertOk();

    expect(readDevice('730000104')->organization_id)->toBe($world['acme']->id);
});

it('refuses the --assign call of one organization for the id of another organization\'s device, and leaves the device alone', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer(Tenancy::apiToken($manager)))
        ->postJson('/api/devices/cli', [
            'id' => '710000002',
            'uuid' => 'uuid-710000002',
            'note' => 'Taken over',
            'device_name' => 'RENAMED',
        ])
        ->assertForbidden();

    $globexDevice = readDevice('710000002');

    expect($globexDevice->organization_id)->toBe($world['globex']->id)
        ->and($globexDevice->note)->toBeNull()
        ->and($globexDevice->hostname)->toBe('host-710000002')
        ->and(Device::withoutGlobalScopes()->withTrashed()->count())->toBe(2);
});

// --- An organization-bound account never moves a row between organizations ----------

it('never lets an account of one organization move a row of its own into another organization, or out of every one', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);
    $customer = Tenancy::customer($world['acme'], 'Ann Acme');

    $this->actingAs($manager, 'web');

    foreach ([$world['globex']->id, null] as $organization) {
        expect(fn () => $world['acmeDevice']->fresh()->forceFill(['organization_id' => $organization])->save())
            ->toThrow(AuthorizationException::class);

        expect(fn () => $customer->fresh()->forceFill(['organization_id' => $organization])->save())
            ->toThrow(AuthorizationException::class);
    }

    expect($world['acmeDevice']->fresh()->organization_id)->toBe($world['acme']->id)
        ->and($customer->fresh()->organization_id)->toBe($world['acme']->id);
});

it('lets a platform administrator file a row wherever the platform decides', function () {
    $world = Tenancy::world();

    $this->actingAs(Tenancy::admin(), 'web');

    $world['acmeDevice']->fresh()->forceFill(['organization_id' => null])->save();

    expect($world['acmeDevice']->fresh()->organization_id)->toBeNull();
});
