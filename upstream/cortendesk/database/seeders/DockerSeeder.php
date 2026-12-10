<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * First-boot seeder for container deployments: the organization baseline
 * (default organization, its backfill, system roles) and the initial admin
 * account — from MYTEL_REMOTE_ADMIN_USERNAME / MYTEL_REMOTE_ADMIN_PASSWORD,
 * never with a built-in password — and nothing else (no demo devices).
 * Idempotent — safe to run on every container start, which is also what
 * applies the organization baseline to an upgraded installation.
 */
class DockerSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(OrganizationSeeder::class);
        $this->call(MyTelSecuritySeeder::class);
    }
}
