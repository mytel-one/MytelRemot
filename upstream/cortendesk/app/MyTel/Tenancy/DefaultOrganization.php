<?php

namespace App\MyTel\Tenancy;

use App\MyTel\Models\Organization;
use Illuminate\Support\Facades\DB;

/**
 * The organization an installation has before it has any (ADR-006).
 *
 * The migration creates it and moves every existing row into it, so a single-organization
 * installation keeps working exactly as before: the same people see the same devices, and
 * only the platform administrators stand outside it. Full administrators stay outside on
 * purpose — they are installation-wide — and their flag is what says so.
 */
final class DefaultOrganization
{
    /** Create the default organization when it is missing; return its id. */
    public static function ensure(): int
    {
        $id = DB::table('organizations')->where('slug', Organization::DEFAULT_SLUG)->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('organizations')->insertGetId([
            'name' => Organization::DEFAULT_NAME,
            'slug' => Organization::DEFAULT_SLUG,
            'note' => null,
            'labels' => null,
            'limits' => null,
            'is_active' => true,
            'suspension' => null,
            'disabled_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Move every tenant-owned row that belongs to no organization into the given one. */
    public static function assignLegacyRows(int $organizationId): void
    {
        $tables = [
            'devices', 'device_groups', 'user_groups', 'address_books', 'roles', 'strategies',
            'invitations', 'device_shares', 'client_downloads',
        ];

        foreach ($tables as $table) {
            DB::table($table)->whereNull('organization_id')->update(['organization_id' => $organizationId]);
        }

        // Full administrators are installation-wide and stay outside every organization.
        DB::table('users')
            ->whereNull('organization_id')
            ->where('is_admin', false)
            ->update(['organization_id' => $organizationId]);
    }
}
