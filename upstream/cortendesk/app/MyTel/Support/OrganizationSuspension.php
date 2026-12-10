<?php

namespace App\MyTel\Support;

use App\MyTel\Models\Organization;
use Illuminate\Support\Facades\DB;

/**
 * What disabling an organization does, and what enabling it gives back.
 *
 * Disabled: every active account of the organization is made inactive and every device
 * of it is put in the recycle bin — the two states every upstream check already honors.
 * A client bearer or an API token of a deactivated account is refused by the guards, a
 * web session ends on its next request, a device in the recycle bin gets no heartbeat
 * answer and no strategy. The accounts and devices are remembered on the organization.
 *
 * Enabled again: exactly those accounts and devices come back. An account that was
 * disabled by hand before, or a device that was deleted by hand before, stays as it was;
 * nothing created while the organization was disabled is touched, because nothing can be
 * created in a disabled organization (OrganizationGate).
 */
class OrganizationSuspension
{
    public function sync(Organization $organization): void
    {
        $organization->is_active ? $this->restore($organization) : $this->suspend($organization);

        $organization->refresh();
    }

    private function suspend(Organization $organization): void
    {
        $users = DB::table('users')
            ->where('organization_id', $organization->getKey())
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $devices = DB::table('devices')
            ->where('organization_id', $organization->getKey())
            ->whereNull('deleted_at')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        DB::transaction(function () use ($organization, $users, $devices): void {
            if ($users !== []) {
                DB::table('users')->whereIn('id', $users)->update(['is_active' => false]);
                DB::table('sessions')->whereIn('user_id', $users)->delete();
            }

            if ($devices !== []) {
                DB::table('devices')->whereIn('id', $devices)->update(['deleted_at' => now()]);
            }

            DB::table('organizations')->where('id', $organization->getKey())->update([
                'suspension' => json_encode(['users' => $users, 'devices' => $devices], JSON_THROW_ON_ERROR),
                'disabled_at' => now(),
            ]);
        });
    }

    private function restore(Organization $organization): void
    {
        $suspension = $organization->suspension ?? [];
        $users = array_map('intval', $suspension['users'] ?? []);
        $devices = array_map('intval', $suspension['devices'] ?? []);

        DB::transaction(function () use ($organization, $users, $devices): void {
            if ($users !== []) {
                DB::table('users')->whereIn('id', $users)->where('is_active', false)->update(['is_active' => true]);
            }

            if ($devices !== []) {
                DB::table('devices')->whereIn('id', $devices)->whereNotNull('deleted_at')->update(['deleted_at' => null]);
            }

            DB::table('organizations')->where('id', $organization->getKey())->update([
                'suspension' => null,
                'disabled_at' => null,
            ]);
        });
    }
}
