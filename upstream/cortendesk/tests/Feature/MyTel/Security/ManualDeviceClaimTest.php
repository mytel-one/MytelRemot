<?php

use App\Livewire\DeviceList;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| A device added by hand is not approved before its client has reported
|--------------------------------------------------------------------------
| The Add device form of the Devices screen used to create the row approved
| and without an identifier. For fifteen minutes, the claim window, whoever
| posted that RustDesk ID first with any hardware identifier took the row
| over, approved: a device an operator had filed, owner and group included,
| became theirs. The window itself is covered by DeviceClaimTest.
|
| Now the row follows the rule of a device that signs in or registers itself:
| pending while the approval gate is on, until its own client has reported and
| an operator has approved it. What the operator chose when adding it is kept.
*/

const MANUAL_DEVICE_ID = '555000777';

/** Switch the approval gate and give back an administrator of the Devices screen. */
function manualDeviceGate(bool $on): User
{
    Setting::put('require_device_approval', $on ? '1' : '0');

    return User::factory()->admin()->create();
}

/** Add the device on the Devices screen, as an operator would. */
function manualDeviceAdd(User $admin, array $form = []): void
{
    Livewire::actingAs($admin)
        ->test(DeviceList::class)
        ->call('create')
        ->set('formRustdeskId', MANUAL_DEVICE_ID)
        ->set('formAlias', $form['alias'] ?? '')
        ->set('formGroupId', $form['group'] ?? 0)
        ->set('formUserId', $form['owner'] ?? 0)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('editingId', null);
}

/** Inventory posted for the device, by whoever knows its RustDesk ID. */
function manualDeviceReport(string $uuid): void
{
    test()->post('/api/sysinfo', [
        'id' => MANUAL_DEVICE_ID,
        'uuid' => $uuid,
        'hostname' => 'POSTED-HOST',
        'username' => 'poster',
        'os' => 'PostedOS',
        'cpu' => 'cpu',
        'memory' => 'memory',
        'version' => '9.9.9',
    ])->assertStatus(200);
}

/** A heartbeat posted for the device. */
function manualDeviceHeartbeat(string $uuid): void
{
    test()->postJson('/api/heartbeat', ['id' => MANUAL_DEVICE_ID, 'uuid' => $uuid])->assertOk();
}

function manualDevice(): Device
{
    return Device::query()->where('rustdesk_id', MANUAL_DEVICE_ID)->sole();
}

it('adds a device by hand as pending while the approval gate is on', function () {
    $admin = manualDeviceGate(true);

    manualDeviceAdd($admin, ['alias' => 'Front desk laptop']);

    expect(manualDevice()->status)->toBe(Device::STATUS_PENDING)
        ->and(manualDevice()->uuid)->toBe('')
        ->and(manualDevice()->alias)->toBe('Front desk laptop');
});

it('is taken by whoever posts its id only into the Pending tab, never as an approved device', function () {
    $admin = manualDeviceGate(true);
    manualDeviceAdd($admin);

    manualDeviceReport('first-poster-uuid');

    $device = manualDevice();
    expect($device->uuid)->toBe('first-poster-uuid')
        ->and($device->hostname)->toBe('POSTED-HOST')
        ->and($device->status)->toBe(Device::STATUS_PENDING);

    // Once one client has it, no other does.
    manualDeviceReport('second-poster-uuid');

    expect(manualDevice()->uuid)->toBe('first-poster-uuid')
        ->and(manualDevice()->status)->toBe(Device::STATUS_PENDING);
});

it('is not approved by a heartbeat either', function () {
    $admin = manualDeviceGate(true);
    manualDeviceAdd($admin);

    manualDeviceHeartbeat('poster-uuid');

    expect(manualDevice()->uuid)->toBe('poster-uuid')
        ->and(manualDevice()->last_online_at)->not->toBeNull()
        ->and(manualDevice()->status)->toBe(Device::STATUS_PENDING);
});

it('keeps what the operator chose, and is approved once its client has reported', function () {
    $admin = manualDeviceGate(true);
    $owner = User::factory()->create();
    $group = DeviceGroup::create(['name' => 'Reception']);

    manualDeviceAdd($admin, ['alias' => 'Front desk laptop', 'owner' => $owner->id, 'group' => $group->id]);
    manualDeviceReport('real-client-uuid');

    Livewire::actingAs($admin)
        ->test(DeviceList::class)
        ->call('approveDevice', manualDevice()->id)
        ->assertHasNoErrors();

    $device = manualDevice();
    expect($device->status)->toBe(Device::STATUS_ACTIVE)
        ->and($device->uuid)->toBe('real-client-uuid')
        ->and($device->alias)->toBe('Front desk laptop')
        ->and($device->user_id)->toBe($owner->id)
        ->and($device->device_group_id)->toBe($group->id);
});

it('says the id waits in the Pending tab when it is added a second time', function () {
    $admin = manualDeviceGate(true);
    manualDeviceAdd($admin);

    Livewire::actingAs($admin)
        ->test(DeviceList::class)
        ->call('create')
        ->set('formRustdeskId', MANUAL_DEVICE_ID)
        ->call('save')
        ->assertHasErrors('formRustdeskId')
        ->assertSee(__('devices.id_taken_pending'));

    expect(Device::query()->where('rustdesk_id', MANUAL_DEVICE_ID)->count())->toBe(1);
});

it('tells the operator the device waits for approval, only while the gate is on', function (bool $on) {
    $admin = manualDeviceGate($on);

    $form = Livewire::actingAs($admin)->test(DeviceList::class)->call('create');

    $form->assertSee(__('devices.pre_register_device_by_its'));

    if ($on) {
        $form->assertSee(__('devices.waits_in_pending_tab_like_any'));
    } else {
        $form->assertDontSee(__('devices.waits_in_pending_tab_like_any'));
    }
})->with(['gate on' => [true], 'gate off' => [false]]);

it('adds a device by hand as approved when the approval gate is off, as a device that registers itself is', function () {
    $admin = manualDeviceGate(false);

    manualDeviceAdd($admin);
    expect(manualDevice()->status)->toBe(Device::STATUS_ACTIVE);

    // The operator trusts devices on first sight here, so the row is claimable
    // inside the window like any other: the gate decides, and this documents it.
    manualDeviceReport('first-poster-uuid');

    expect(manualDevice()->uuid)->toBe('first-poster-uuid')
        ->and(manualDevice()->status)->toBe(Device::STATUS_ACTIVE);
});
