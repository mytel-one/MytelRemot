<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Organizations (ADR-006) and the customer-support records they own.
 *
 * Every tenant-owned table carries a nullable organization_id and, like the upstream core
 * tables, no foreign key on it: the application decides what happens to a row when its
 * organization goes away. NULL marks a row the platform itself owns. Pivots do declare
 * constrained keys, as the upstream pivots do.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug', 100)->unique();
            $table->string('note', 1000)->nullable();
            $table->json('labels')->nullable();
            // max_devices, max_users, max_concurrent_sessions, plan. The first two are enforced.
            $table->json('limits')->nullable();
            $table->boolean('is_active')->default(true);
            // While disabled: the accounts and devices that were cut off, to give back on enable.
            $table->json('suspension')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->index();
            $table->foreignId('parent_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name');
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->index();
            $table->string('name');
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->index();
            $table->string('company')->nullable();
            $table->string('contact_person');
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->text('note')->nullable();
            $table->json('labels')->nullable();
            // The account of the organization responsible for this customer.
            $table->foreignId('account_manager_id')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->index();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('support_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->index();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            // No key on purpose: a device is soft-deleted and restored, never removed by its case.
            $table->foreignId('device_id')->nullable()->index();
            $table->string('ticket_ref', 64)->nullable()->index();
            $table->string('subject');
            $table->text('note')->nullable();
            $table->string('status', 32)->default('open')->index();
            $table->foreignId('assignee_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->index();
            $table->string('name');
            $table->string('url', 2048);
            // Encrypted with the application key (encrypted cast on the model).
            $table->text('secret')->nullable();
            $table->json('events')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_delivery_at')->nullable();
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_device', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'device_id']);
        });

        Schema::create('customer_technician', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'user_id']);
        });

        Schema::create('team_user', function (Blueprint $table) {
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['team_id', 'user_id']);
        });

        Schema::create('customer_team', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'team_id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'customer_team', 'team_user', 'customer_technician', 'customer_device',
            'webhooks', 'support_cases', 'customer_notes', 'customers', 'teams', 'departments', 'organizations',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
