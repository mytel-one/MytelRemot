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

        $id = (int) DB::table('organizations')->insertGetId([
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

        // Written past the model, so nothing flushed what the registry may already know.
        OrganizationRegistry::flush();

        return $id;
    }

    /**
     * Move every tenant-owned row that belongs to no organization into the given one.
     *
     * Safe to run again: only rows without an organization move, so nothing a platform
     * administrator filed is ever moved twice. Full administrators stay outside every
     * organization, and so do the system roles — they are the platform's own rows, which
     * every organization shares (the migration runs this before it inserts them).
     */
    public static function assignLegacyRows(int $organizationId): void
    {
        $tables = [
            'devices', 'device_groups', 'user_groups', 'address_books', 'strategies',
            'invitations', 'device_shares', 'client_downloads',
        ];

        foreach ($tables as $table) {
            DB::table($table)->whereNull('organization_id')->update(['organization_id' => $organizationId]);
        }

        DB::table('roles')
            ->whereNull('organization_id')
            ->where('is_system', false)
            ->update(['organization_id' => $organizationId]);

        // Full administrators are installation-wide and stay outside every organization.
        DB::table('users')
            ->whereNull('organization_id')
            ->where('is_admin', false)
            ->update(['organization_id' => $organizationId]);
    }

    /**
     * The backfill of an installation with one organization, applied again at every start.
     *
     * There, a row without an organization can belong to nobody else: it was written past
     * the model (a command, a seeder with its events off) and the accounts of the
     * organization could not see it. It is filed now. Nothing an administrator decided is
     * touched, because nothing on the console files a row in no organization on purpose.
     *
     * With several organizations it is the other way round: a row without one is the
     * platform's by design — an account or a pending device waiting for a platform
     * administrator to name its organization — so nothing moves.
     */
    public static function backfill(): void
    {
        $only = OrganizationRegistry::current()->singleId();

        if ($only !== null && $only === self::ensure()) {
            self::assignLegacyRows($only);
        }
    }
}
