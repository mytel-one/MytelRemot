<?php

namespace App\MyTel\Tenancy;

use App\Models\Role;
use App\MyTel\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A model whose rows belong to an organization (ADR-006).
 *
 * Every query is held to the actor's organization; platform administrators, and code that
 * runs for the installation itself (artisan, scheduler, tokenless client calls), see
 * everything. `organization_id` is null only on rows the platform owns: existing data is
 * moved into the default organization by the migration, and a new row takes one on the
 * way in unless several organizations exist and nobody chose one.
 */
trait BelongsToOrganization
{
    /**
     * Platform-level rows every organization may see and use, by model class: definitions
     * the platform maintains for the whole installation. Roles are the one case — a role
     * name is unique installation-wide, so the system roles exist once, not per organization.
     */
    private const ORGANIZATION_SHARED_COLUMNS = [
        Role::class => 'is_system',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public static function bootBelongsToOrganization(): void
    {
        OrganizationAuditScope::register();

        static::addGlobalScope('organization', function (Builder $query): void {
            Tenant::current()->constrain(
                $query,
                $query->getModel()->qualifyColumn('organization_id'),
                self::ORGANIZATION_SHARED_COLUMNS[static::class] ?? null,
            );
        });

        static::creating(function (Model $model): void {
            OrganizationAssignment::creating($model);
        });

        static::updating(function (Model $model): void {
            OrganizationAssignment::updating($model);
        });
    }
}
