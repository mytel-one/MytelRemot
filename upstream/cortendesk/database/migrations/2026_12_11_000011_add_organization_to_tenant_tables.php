<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tenant key on the upstream tables (ADR-006).
 *
 * organization_id is nullable and indexed on every tenant-owned table, with no foreign
 * key, like the upstream core tables. NULL is a row the platform itself owns: invisible
 * to organization-bound accounts, visible to platform administrators. The following
 * migration moves every existing row into the default organization.
 */
return new class extends Migration
{
    /** Tables whose rows belong to an organization. */
    private const TENANT_TABLES = [
        'users', 'devices', 'device_groups', 'user_groups', 'address_books', 'roles',
        'strategies', 'invitations', 'device_shares', 'client_downloads',
    ];

    public function up(): void
    {
        foreach (self::TENANT_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('organization_id')->nullable()->index();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            // A customer contact and the department the account sits in.
            $table->foreignId('customer_id')->nullable()->index();
            $table->foreignId('department_id')->nullable()->index();
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->index();
        });

        Schema::table('roles', function (Blueprint $table) {
            // System roles: defined once by the platform, visible to every organization.
            $table->boolean('is_system')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('is_system');
        });

        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('customer_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['customer_id', 'department_id']);
        });

        foreach (self::TENANT_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('organization_id');
            });
        }
    }
};
