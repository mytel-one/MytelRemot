<?php

namespace App\MyTel\Support;

use App\Models\Device;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Checks made when a device row comes into existence, after its organization is known.
 */
final class DeviceRegistration
{
    public static function guard(Device $device): void
    {
        // RustDesk ids are handed out by one ID server for the whole installation, so the
        // row that holds an id may belong to another organization and be invisible here.
        // The lookup that led to this insert saw only the caller's organization; refusing
        // now is what keeps that device out of the caller's reach, and turns what would be
        // a database unique-violation error into a plain denial.
        if (Device::withoutGlobalScopes()->where('rustdesk_id', $device->rustdesk_id)->exists()) {
            throw new HttpException(403, 'This device is registered to another organization.');
        }

        OrganizationLimits::assertDevices(
            $device->organization_id === null ? null : (int) $device->organization_id,
        );
    }
}
