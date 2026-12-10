<?php

namespace Database\Seeders;

use App\MyTel\Tenancy\DefaultOrganization;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Database\Seeder;

/**
 * The organization baseline: the default organization, its backfill and the system roles.
 *
 * Run at every start of an upgraded installation — DatabaseSeeder and DockerSeeder (the
 * one the container entry point calls) both call it — and idempotent, so nothing an
 * administrator decided is touched:
 *
 *  - the default organization is created only when it is missing, and its name, limits and
 *    state are never written over;
 *  - the backfill moves only rows that belong to no organization, and only while the
 *    installation has the one organization (DefaultOrganization::backfill);
 *  - a system role is inserted only when no role carries its name; a matrix an
 *    administrator has tuned is never overwritten.
 *
 *   php artisan db:seed --class=OrganizationSeeder --force
 */
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        DefaultOrganization::ensure();
        DefaultOrganization::backfill();
        SystemRoles::ensure();
    }
}
