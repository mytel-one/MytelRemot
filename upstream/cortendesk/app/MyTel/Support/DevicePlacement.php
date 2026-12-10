<?php

namespace App\MyTel\Support;

use App\Models\Device;
use App\MyTel\Models\Organization;
use App\MyTel\Tenancy\OrganizationRegistry;
use App\MyTel\Tenancy\Tenant;
use Illuminate\Validation\ValidationException;

/**
 * Where a pending device goes when it is approved on the upstream Devices screen (DEF-011).
 *
 * The screen knows nothing of organizations, so the rule lives here and the screen asks:
 *
 *  - an installation with the one organization: the device takes it, nobody is asked;
 *  - a device that already has one: it keeps it;
 *  - otherwise (several organizations, a device that belongs to none) a platform
 *    administrator names the organization. There is no default to fall back on — the
 *    device is filed by a choice and by nothing else.
 *
 * An organization-bound account approves devices of its own organization only; one that
 * reaches an unfiled device by another path files it into its own (the model hook does
 * that), which is the safe default.
 */
final class DevicePlacement
{
    /**
     * The organizations the device may be approved into, by id and name. Empty when there
     * is nothing to choose.
     *
     * @return array<int, string>
     */
    public static function approvalChoices(Device $device): array
    {
        if ($device->organization_id !== null || OrganizationRegistry::current()->singleId() !== null) {
            return [];
        }

        $approver = Tenant::current()->user();

        if ($approver === null || ! $approver->isPlatformAdmin()) {
            return [];
        }

        return Organization::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The attributes that file the device into the organization chosen for it. Empty when
     * there is nothing to choose; a missing or unusable choice is refused under $errorField,
     * so nothing is ever filed by accident.
     *
     * @return array<string, int>
     */
    public static function approvalAttributes(Device $device, mixed $choice, string $errorField): array
    {
        if (self::approvalChoices($device) === []) {
            return [];
        }

        $organization = is_scalar($choice) && (string) $choice !== ''
            ? Organization::query()->find((int) $choice)
            : null;

        if ($organization === null || ! $organization->is_active) {
            throw ValidationException::withMessages([$errorField => __('mytel.error_choose_organization')]);
        }

        return ['organization_id' => $organization->getKey()];
    }
}
