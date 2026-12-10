<?php

/*
|--------------------------------------------------------------------------
| DEF-011 — approving a pending device places it in an organization
|--------------------------------------------------------------------------
|
| The upstream Devices screen knows nothing of organizations. A device approved there
| takes one anyway: the default organization of a single-organization installation; its
| own, when it already has one. With several organizations and a device that belongs to
| none, a platform administrator chooses in the row, and nothing is filed without the
| choice — an account of an organization approves the devices of that organization only.
*/

use App\Livewire\DeviceList;
use App\Models\Device;
use App\Models\Setting;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

/** A device held by the approval gate that belongs to no organization, through the endpoint that makes one. */
function unfiledPendingDevice(string $id): Device
{
    Setting::put('require_device_approval', '1');

    test()->postJson('/api/sysinfo', [
        'id' => $id,
        'uuid' => 'uuid-'.$id,
        'hostname' => 'host-'.$id,
        'os' => 'windows / Windows 11',
        'username' => 'winuser',
        'version' => '1.4.2',
    ])->assertOk();

    return Device::withoutGlobalScopes()->withTrashed()->where('rustdesk_id', $id)->firstOrFail();
}

function readPendingDevice(Device $device): Device
{
    return Device::withoutGlobalScopes()->withTrashed()->findOrFail($device->getKey());
}

it('files a device approved on the Devices screen into the only organization', function () {
    $organizationId = (int) DB::table('organizations')->value('id');

    $device = unfiledPendingDevice('730000201');

    // The endpoint already filed it: an installation with one organization files every
    // new row into it. A row that got in past the model — written straight to the table —
    // is the one that still belongs to none when it is approved.
    expect($device->organization_id)->toBe($organizationId);

    DB::table('devices')->where('id', $device->getKey())->update(['organization_id' => null]);

    $this->actingAs(Tenancy::admin(), 'web');

    // Nothing to choose: the row shows no organization picker.
    Livewire::test(DeviceList::class)
        ->set('pendingTab', true)
        ->assertOk()
        ->assertSee('730000201')
        ->assertDontSee('mytel-approval-organization')
        ->call('approveDevice', $device->getKey())
        ->assertHasNoErrors();

    expect(readPendingDevice($device)->organization_id)->toBe($organizationId)
        ->and(readPendingDevice($device)->status)->toBe(Device::STATUS_ACTIVE);
});

it('refuses to approve a device that belongs to no organization until a platform administrator names one', function () {
    $world = Tenancy::world();
    $device = unfiledPendingDevice('730000202');

    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(DeviceList::class)
        ->set('pendingTab', true)
        ->assertOk()
        ->assertSee('mytel-approval-organization')
        ->assertSee('Acme')
        ->assertSee('Globex')
        ->call('approveDevice', $device->getKey())
        ->assertHasErrors('approvalOrganizations.'.$device->getKey());

    // Posted by hand, a choice that is no organization, or a disabled one, files nothing.
    $disabled = Tenancy::organization('Disabled co');
    $disabled->update(['is_active' => false]);

    foreach (['', '999999', (string) $disabled->getKey()] as $choice) {
        Livewire::test(DeviceList::class)
            ->set('approvalOrganizations.'.$device->getKey(), $choice)
            ->call('approveDevice', $device->getKey())
            ->assertHasErrors('approvalOrganizations.'.$device->getKey());
    }

    expect(readPendingDevice($device)->organization_id)->toBeNull()
        ->and(readPendingDevice($device)->status)->toBe(Device::STATUS_PENDING);
});

it('files a device into the organization a platform administrator chooses on the Devices screen', function () {
    $world = Tenancy::world();
    $device = unfiledPendingDevice('730000203');

    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(DeviceList::class)
        ->set('approvalOrganizations.'.$device->getKey(), (string) $world['globex']->getKey())
        ->call('approveDevice', $device->getKey())
        ->assertHasNoErrors();

    expect(readPendingDevice($device)->organization_id)->toBe($world['globex']->id)
        ->and(readPendingDevice($device)->status)->toBe(Device::STATUS_ACTIVE);
});

it('refuses on the Devices screen a device beyond the device limit of the organization chosen for it', function () {
    $world = Tenancy::world();
    $world['globex']->update(['limits' => ['max_devices' => 1]]);
    $device = unfiledPendingDevice('730000204');

    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(DeviceList::class)
        ->set('approvalOrganizations.'.$device->getKey(), (string) $world['globex']->getKey())
        ->call('approveDevice', $device->getKey())
        ->assertHasErrors('organization');

    expect(readPendingDevice($device)->organization_id)->toBeNull()
        ->and(readPendingDevice($device)->status)->toBe(Device::STATUS_PENDING);
});

it('keeps a device in the organization it already has when it is approved', function () {
    $world = Tenancy::world();
    $device = Tenancy::device($world['acme'], '730000205', ['status' => Device::STATUS_PENDING]);

    $this->actingAs(Tenancy::admin(), 'web');

    // A choice posted for it is ignored: the device is not one that belongs to no organization.
    Livewire::test(DeviceList::class)
        ->set('approvalOrganizations.'.$device->getKey(), (string) $world['globex']->getKey())
        ->call('approveDevice', $device->getKey())
        ->assertHasNoErrors();

    expect(readPendingDevice($device)->organization_id)->toBe($world['acme']->id)
        ->and(readPendingDevice($device)->status)->toBe(Device::STATUS_ACTIVE);
});

it('lets an account of an organization approve the pending devices of that organization and no other', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);
    // Owned by the manager: the Devices screen also keeps to each account's own devices.
    $own = Tenancy::device($world['acme'], '730000206', ['status' => Device::STATUS_PENDING, 'user_id' => $manager->id]);
    $theirs = Tenancy::device($world['globex'], '730000207', ['status' => Device::STATUS_PENDING]);
    $nobody['device'] = unfiledPendingDevice('730000208');

    $this->actingAs($manager, 'web');

    Livewire::test(DeviceList::class)
        ->set('pendingTab', true)
        ->assertOk()
        ->assertSee('730000206')
        ->assertDontSee('730000207')
        ->assertDontSee('730000208')
        ->assertDontSee('mytel-approval-organization');

    foreach ([$theirs, $nobody['device']] as $notTheirs) {
        Livewire::test(DeviceList::class)->call('approveDevice', $notTheirs->getKey())->assertStatus(404);
    }

    Livewire::test(DeviceList::class)
        ->call('approveDevice', $own->getKey())
        ->assertHasNoErrors();

    expect(readPendingDevice($own)->organization_id)->toBe($world['acme']->id)
        ->and(readPendingDevice($own)->status)->toBe(Device::STATUS_ACTIVE)
        ->and(readPendingDevice($theirs)->status)->toBe(Device::STATUS_PENDING)
        ->and(readPendingDevice($nobody['device'])->status)->toBe(Device::STATUS_PENDING)
        ->and(readPendingDevice($nobody['device'])->organization_id)->toBeNull();
});
