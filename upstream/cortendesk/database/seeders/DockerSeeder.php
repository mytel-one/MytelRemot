<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * First-boot seeder for container deployments: creates the initial admin
 * account — from MYTEL_REMOTE_ADMIN_USERNAME / MYTEL_REMOTE_ADMIN_PASSWORD,
 * never with a built-in password — and nothing else (no demo devices).
 * Idempotent — safe to run on every container start.
 */
class DockerSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MyTelSecuritySeeder::class);
    }
}
