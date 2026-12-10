<?php

use App\Models\AlarmLog;
use App\Models\AuditConnection;
use App\Models\AuditFileTransfer;
use App\Models\Device;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| Audit records are accepted only for registered devices
|--------------------------------------------------------------------------
| /api/audit/conn, /file and /alarm carry no credential. Anyone who knew a
| device id could add to its session history and raise alarms against it.
| Now a record is stored only for a device the console has registered, not one
| in the recycle bin, and only when its uuid does not contradict the one on
| record. The three endpoints are also capped per device id on its own.
*/

/** An audit post as the controlled device sends it. */
function auditPosts(string $id, ?string $uuid = 'device-uuid'): array
{
    return [
        fn () => test()->post('/api/audit/conn', ['id' => $id, 'uuid' => $uuid, 'action' => 'new', 'conn_id' => 7]),
        fn () => test()->post('/api/audit/file', ['id' => $id, 'uuid' => $uuid, 'path' => 'C:/Users', 'info' => '{"num":1}']),
        fn () => test()->post('/api/audit/alarm', ['id' => $id, 'uuid' => $uuid, 'typ' => 1, 'info' => 'many failed attempts']),
    ];
}

function registeredDevice(array $attributes = []): Device
{
    return Device::create(array_merge(['rustdesk_id' => '123456789', 'uuid' => 'device-uuid'], $attributes));
}

function storedAuditRecords(): int
{
    return AuditConnection::query()->count() + AuditFileTransfer::query()->count() + AlarmLog::query()->count();
}

it('refuses records for a device the console does not know', function () {
    foreach (auditPosts('123456789') as $post) {
        $post()->assertNotFound()->assertJsonPath('error', 'Unknown device');
    }

    expect(storedAuditRecords())->toBe(0);
});

it('refuses records for a device in the recycle bin', function () {
    registeredDevice()->delete();

    foreach (auditPosts('123456789') as $post) {
        $post()->assertNotFound();
    }

    expect(storedAuditRecords())->toBe(0);
});

it('stores records for a registered device, pending or approved', function () {
    registeredDevice();

    foreach (auditPosts('123456789') as $post) {
        // The success answer stays what the client expects: 200, empty body.
        $post()->assertStatus(200)->assertContent('');
    }

    expect(storedAuditRecords())->toBe(3);
});

it('stores records for a pending device too', function () {
    registeredDevice(['status' => Device::STATUS_PENDING]);

    foreach (auditPosts('123456789') as $post) {
        $post()->assertStatus(200);
    }
});

it('refuses a record whose uuid contradicts the registered device', function () {
    $device = registeredDevice();

    foreach (auditPosts('123456789', 'another-machine') as $post) {
        $post()->assertNotFound();
    }

    // Clients that send no uuid at all are not contradicting anything.
    foreach (auditPosts('123456789', '') as $post) {
        $post()->assertStatus(200);
    }

    expect($device->fresh()->uuid)->toBe('device-uuid');
});

it('refuses the tokenless session note for a device the console does not know', function () {
    $this->post('/api/audit/conn', ['id' => '123456789', 'session_id' => '1', 'note' => 'forged'])
        ->assertNotFound();

    registeredDevice();

    // For a registered device the same post is answered the usual way.
    $this->post('/api/audit/conn', ['id' => '123456789', 'session_id' => '1', 'note' => 'legitimate'])
        ->assertStatus(200);
});

// --- Rate limit per device --------------------------------------------------

function auditConnectionPost(string $id, int $connId): TestResponse
{
    return test()->postJson('/api/audit/conn', ['id' => $id, 'uuid' => 'device-uuid', 'action' => 'close', 'conn_id' => $connId]);
}

it('caps what one device id may post, from one address', function () {
    registeredDevice();

    for ($i = 1; $i <= 120; $i++) {
        auditConnectionPost('123456789', $i)->assertStatus(200);
    }

    auditConnectionPost('123456789', 121)->assertStatus(429);

    // The cap is the device's own: another device from the address is unaffected.
    registeredDevice(['rustdesk_id' => '987654321']);
    auditConnectionPost('987654321', 1)->assertStatus(200);
});

it('caps what one device id may post, whatever the address it comes from', function () {
    registeredDevice();

    // Sixty records from each of two addresses: below the per-address limits,
    // over the 120 one device id may post in a minute.
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1']);
    for ($i = 1; $i <= 60; $i++) {
        auditConnectionPost('123456789', $i)->assertStatus(200);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
    for ($i = 61; $i <= 120; $i++) {
        auditConnectionPost('123456789', $i)->assertStatus(200);
    }

    auditConnectionPost('123456789', 121)->assertStatus(429);

    // Heartbeats from the same device have their own, separate budget.
    $this->postJson('/api/heartbeat', ['id' => '123456789', 'uuid' => 'device-uuid'])->assertOk();
});

it('counts refused records against the cap too', function () {
    // An unknown id is refused each time and still cannot be flooded.
    for ($i = 1; $i <= 120; $i++) {
        auditConnectionPost('123456789', $i)->assertNotFound();
    }

    auditConnectionPost('123456789', 121)->assertStatus(429);
});
