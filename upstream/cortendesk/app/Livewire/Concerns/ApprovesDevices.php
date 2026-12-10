<?php

namespace App\Livewire\Concerns;

use App\Models\Device;
use App\MyTel\Support\DevicePlacement;

/**
 * Placing a pending device when it is approved (ADR-006, DEF-011).
 *
 * approveDevice() adds approvalOrganization() to what it writes. On an installation with
 * the one organization, and for a device that already has one, that is nothing: the model
 * hook files the device. With several organizations and a device that belongs to none, a
 * platform administrator chooses in the row (resources/views/mytel/partials/
 * approval-organization), and an approval without a choice is refused.
 */
trait ApprovesDevices
{
    /** @var array<int, int> The organization chosen for approving a device, by device id. */
    public array $approvalOrganizations = [];

    /**
     * The organization the approver chose for this device, as attributes to save.
     *
     * @return array<string, int>
     */
    protected function approvalOrganization(Device $device): array
    {
        return DevicePlacement::approvalAttributes(
            $device,
            $this->approvalOrganizations[$device->getKey()] ?? null,
            'approvalOrganizations.'.$device->getKey(),
        );
    }
}
