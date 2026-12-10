<?php

use App\MyTel\Tenancy\DefaultOrganization;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Database\Migrations\Migration;

/**
 * One organization to start with (ADR-006).
 *
 * Creates the default organization, moves every existing row into it, and seeds the
 * system roles. A single-organization installation therefore keeps working exactly as
 * before: the same accounts see the same devices. Full administrators stay outside the
 * organization, because they are installation-wide.
 *
 * Nothing is undone on rollback: the rows exist either way, and putting ten thousand
 * rows back to "no organization" would only hide them from everybody.
 */
return new class extends Migration
{
    public function up(): void
    {
        $organizationId = DefaultOrganization::ensure();

        DefaultOrganization::assignLegacyRows($organizationId);
        SystemRoles::ensure();
    }

    public function down(): void
    {
        // Intentionally left in place; see above.
    }
};
