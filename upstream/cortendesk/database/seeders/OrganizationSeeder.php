<?php

namespace Database\Seeders;

use App\MyTel\Tenancy\DefaultOrganization;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Database\Seeder;

/**
 * The organization baseline: the default organization and the system roles.
 *
 * Idempotent — run it on every upgrade. The default organization is created only when
 * missing, and a system role is inserted only when no role carries its name; a matrix an
 * administrator has tuned is never overwritten.
 *
 *   php artisan db:seed --class=OrganizationSeeder --force
 */
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        DefaultOrganization::ensure();
        SystemRoles::ensure();
    }
}
