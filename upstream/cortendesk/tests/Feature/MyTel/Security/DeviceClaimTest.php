<?php

use App\Models\ClientToken;
use App\Models\Device;
use App\Models\User;
use Database\Seeders\DockerSeeder;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| A device row can be claimed only while it is still new
|--------------------------------------------------------------------------
| POST /api/sysinfo and POST /api/heartbeat carry no credential. A row whose
| uuid is still empty used to accept whatever the first sender claimed to be:
| anyone could rewrite the device's name, system and user, pin a uuid of their
| own, and leave the real device's heartbeats ignored from then on.
|
| Now such a row is claimed only while the device is pending, or was only just
| registered, or when the request carries a client token issued to that very
| device. A device that has a uuid is closed to everyone who does not know it.
*/

/**
 * A device row registered a day ago, so outside the window in which it may be
 * claimed. `created_at` is not fillable, hence the second write.
 */
function claimableDevice(array $attributes = []): Device
{
    $createdAt = $attributes['created_at'] ?? now()->subDay();
    unset($attributes['created_at']);

    $device = Device::create(array_merge([
        'rustdesk_id' => '123456789',
        'uuid' => '',
        'status' => Device::STATUS_ACTIVE,
    ], $attributes));

    $device->forceFill(['created_at' => $createdAt])->saveQuietly();

    return $device->fresh();
}

/** Inventory posted for a device id. */
function postedSysinfo(string $uuid, array $headers = [], string $id = '123456789'): TestResponse
{
    return test()->withHeaders($headers)->post('/api/sysinfo', [
        'id' => $id,
        'uuid' => $uuid,
        'hostname' => 'POSTED-HOST',
        'username' => 'poster',
        'os' => 'PostedOS',
        'cpu' => 'cpu',
        'memory' => 'memory',
        'version' => '9.9.9',
    ]);
}

function postedHeartbeat(string $uuid, string $id = '123456789'): TestResponse
{
    return test()->postJson('/api/heartbeat', ['id' => $id, 'uuid' => $uuid]);
}

/** Assert the posted inventory was not written and presence was not moved. */
function expectDeviceUntouched(Device $device): void
{
    $fresh = $device->fresh();

    expect($fresh->uuid)->toBe($device->uuid)
        ->and($fresh->hostname)->toBe($device->hostname)
        ->and($fresh->username)->toBe($device->username)
        ->and($fresh->os)->toBe($device->os)
        ->and($fresh->last_online_at?->toAtomString())->toBe($device->last_online_at?->toAtomString());
}

/** Assert the posted inventory was written. */
function expectDeviceWritten(Device $device, string $uuid): void
{
    $fresh = $device->fresh();

    expect($fresh->uuid)->toBe($uuid)
        ->and($fresh->hostname)->toBe('POSTED-HOST')
        ->and($fresh->username)->toBe('poster')
        ->and($fresh->last_online_at)->not->toBeNull();
}

// --- An approved device that has no uuid yet --------------------------------

it('is no longer rewritten by whoever posts its sysinfo', function () {
    $device = claimableDevice(['hostname' => 'REAL-HOST', 'username' => 'real-user', 'os' => 'RealOS']);

    // Acknowledged, so that the client stops retrying — and nothing else.
    postedSysinfo('poster-uuid')->assertStatus(200);

    expectDeviceUntouched($device);
});

it('is no longer pinned to another uuid through a heartbeat', function () {
    $device = claimableDevice();

    postedHeartbeat('poster-uuid')->assertOk();

    expectDeviceUntouched($device);
});

it('ignores a heartbeat that names no uuid either', function () {
    $device = claimableDevice();

    postedHeartbeat('')->assertOk();

    expectDeviceUntouched($device);
});

// --- A device that has a uuid -----------------------------------------------

it('keeps its uuid against a sysinfo that sends none', function () {
    // Sending none used to empty the stored uuid, which opened the row again.
    $device = claimableDevice(['uuid' => 'real-uuid', 'hostname' => 'REAL-HOST']);

    postedSysinfo('')->assertStatus(200);

    expectDeviceUntouched($device);
});

it('keeps its uuid against a sysinfo that sends another one', function () {
    $device = claimableDevice(['uuid' => 'real-uuid', 'hostname' => 'REAL-HOST']);

    postedSysinfo('poster-uuid')->assertStatus(200);

    expectDeviceUntouched($device);
});

it('still takes inventory from the device that knows its uuid', function () {
    $device = claimableDevice(['uuid' => 'real-uuid']);

    postedSysinfo('real-uuid')->assertStatus(200);

    expectDeviceWritten($device, 'real-uuid');
});

it('accepts the uuid in either stored form, as imports left them', function () {
    // Databases imported from lejianwen hold plain uuids; clients send base64.
    $plain = '0123456789abcdef';
    $device = claimableDevice(['uuid' => $plain]);

    postedSysinfo(base64_encode($plain))->assertStatus(200);

    // Pinned in the form the client sends, so later comparisons are direct.
    expectDeviceWritten($device, base64_encode($plain));
});

it('still answers the presence of a device that sends no uuid in its heartbeat', function () {
    $device = claimableDevice(['uuid' => 'real-uuid']);

    postedHeartbeat('')->assertOk();

    $fresh = $device->fresh();

    expect($fresh->uuid)->toBe('real-uuid')
        ->and($fresh->last_online_at)->not->toBeNull();
});

it('ignores a heartbeat from another uuid', function () {
    $device = claimableDevice(['uuid' => 'real-uuid']);

    postedHeartbeat('poster-uuid')->assertOk();

    expectDeviceUntouched($device);
});

// --- While the row can still be claimed -------------------------------------

it('is claimed by its first sysinfo while it is pending', function () {
    $device = claimableDevice(['status' => Device::STATUS_PENDING]);

    postedSysinfo('real-uuid')->assertStatus(200);

    expectDeviceWritten($device, 'real-uuid');
    expect($device->fresh()->status)->toBe(Device::STATUS_PENDING);
});

it('is claimed by its first heartbeat while it is pending', function () {
    $device = claimableDevice(['status' => Device::STATUS_PENDING]);

    postedHeartbeat('real-uuid')->assertOk();

    expect($device->fresh()->uuid)->toBe('real-uuid')
        ->and($device->fresh()->last_online_at)->not->toBeNull();
});

it('stays claimable for a few minutes after it was registered, and no longer', function () {
    config(['mytel.device_claim_window_minutes' => 15]);

    $fresh = claimableDevice(['created_at' => now()->subMinutes(14)]);
    postedSysinfo('real-uuid')->assertStatus(200);
    expectDeviceWritten($fresh, 'real-uuid');

    $old = claimableDevice(['rustdesk_id' => '987654321', 'created_at' => now()->subMinutes(16)]);
    postedSysinfo('real-uuid', [], '987654321')->assertStatus(200);
    expectDeviceUntouched($old);
});

it('is closed again once it has been claimed and approved', function () {
    $device = claimableDevice(['status' => Device::STATUS_PENDING]);
    postedSysinfo('first-uuid')->assertStatus(200);
    $device->update(['status' => Device::STATUS_ACTIVE]);
    $device = $device->fresh();

    postedSysinfo('second-uuid')->assertStatus(200);

    expectDeviceUntouched($device);
});

// --- With a client token issued to the device -------------------------------

it('is claimed by a client token that was issued to this device', function () {
    $device = claimableDevice();
    $plain = ClientToken::issue(User::factory()->create(), ['id' => '123456789'])->plainText();

    postedSysinfo('real-uuid', ['Authorization' => 'Bearer '.$plain])->assertStatus(200);

    expectDeviceWritten($device, 'real-uuid');
});

it('is not claimed by a token issued to another device', function () {
    $device = claimableDevice();
    $plain = ClientToken::issue(User::factory()->create(), ['id' => '999999999'])->plainText();

    postedSysinfo('real-uuid', ['Authorization' => 'Bearer '.$plain])->assertStatus(200);

    expectDeviceUntouched($device);
});

it('is not claimed by a token that was signed in with another uuid', function () {
    $device = claimableDevice();
    $plain = ClientToken::issue(User::factory()->create(), ['id' => '123456789', 'uuid' => 'signed-in-uuid'])->plainText();

    postedSysinfo('real-uuid', ['Authorization' => 'Bearer '.$plain])->assertStatus(200);

    expectDeviceUntouched($device);
});

it('is not claimed by an expired token', function () {
    $device = claimableDevice();
    $token = ClientToken::issue(User::factory()->create(), ['id' => '123456789']);
    $token->update(['expires_at' => now()->subMinute()]);

    postedSysinfo('real-uuid', ['Authorization' => 'Bearer '.$token->plainText()])->assertStatus(200);

    expectDeviceUntouched($device);
});

// --- The approval gate is on by default -------------------------------------

it('leaves a device nobody has seen before waiting for approval', function () {
    $this->seed(DockerSeeder::class);

    postedSysinfo('real-uuid', [], '555000111')->assertStatus(200);

    expect(Device::query()->where('rustdesk_id', '555000111')->sole()->status)->toBe(Device::STATUS_PENDING);
});
