<?php

namespace App\MyTel\Tenancy;

use App\MyTel\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Organization lookups for the tenancy code, cached in the container.
 *
 * Bound to the application instance rather than a static: one HTTP request, one queue job
 * and one test each answer for themselves. Organization model events call flush() whenever a
 * row is saved or deleted, so the cache never outlives a change made through the model.
 */
class OrganizationRegistry
{
    private const BINDING = 'mytel.tenant.organization-registry';

    /** @var array<int, Organization|null> */
    private array $organizations = [];

    private ?int $singleId = null;

    private bool $singleKnown = false;

    private ?int $defaultId = null;

    private bool $defaultKnown = false;

    public static function current(): self
    {
        $app = app();

        if (! $app->bound(self::BINDING)) {
            $app->instance(self::BINDING, new self);
        }

        return $app->make(self::BINDING);
    }

    /** Drop everything cached; Organization model events call this on every save and delete. */
    public static function flush(): void
    {
        $app = app();

        if ($app->bound(self::BINDING)) {
            $app->forgetInstance(self::BINDING);
        }
    }

    /** The organization row, or null when it does not exist. */
    public function find(int $id): ?Organization
    {
        if (! array_key_exists($id, $this->organizations)) {
            $this->organizations[$id] = Organization::withoutGlobalScopes()->find($id);
        }

        return $this->organizations[$id];
    }

    /** False for an organization that was deleted meanwhile. */
    public function isActive(int $id): bool
    {
        return (bool) $this->find($id)?->is_active;
    }

    /**
     * The only organization of a single-organization installation, null when there are
     * several or none. Before the organizations table exists (an installation being
     * migrated for the first time) the answer is null as well.
     */
    public function singleId(): ?int
    {
        if (! $this->singleKnown) {
            try {
                $ids = DB::table('organizations')->pluck('id');
            } catch (QueryException) {
                $ids = collect();
            }

            $this->singleId = $ids->count() === 1 ? (int) $ids->first() : null;
            $this->singleKnown = true;
        }

        return $this->singleId;
    }

    /**
     * The default organization (ADR-006): the one the migration makes and the Organizations
     * screen never deletes. An account that is not a platform administrator goes there when
     * nobody named an organization and the installation has several. Null when the row is
     * gone, or before the organizations table exists.
     */
    public function defaultId(): ?int
    {
        if (! $this->defaultKnown) {
            try {
                $id = DB::table('organizations')->where('slug', Organization::DEFAULT_SLUG)->value('id');
            } catch (QueryException) {
                $id = null;
            }

            $this->defaultId = $id === null ? null : (int) $id;
            $this->defaultKnown = true;
        }

        return $this->defaultId;
    }
}
