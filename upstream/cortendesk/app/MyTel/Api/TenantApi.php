<?php

namespace App\MyTel\Api;

use App\Models\User;
use App\MyTel\Models\Organization;
use App\MyTel\Tenancy\OrganizationRegistry;
use App\MyTel\Tenancy\Tenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Tenant scope of the automation API (API-002).
 *
 * Nothing here filters a row of its own. Every tenant-owned model is held to
 * the actor's organization by the global scope of the tenancy package
 * (BelongsToOrganization, OrganizationAuditScope), and Tenant answers who is
 * acting: with a token it is the account that issued it, so a list, a lookup by
 * id and a write all reach that account's organization and nothing else, and a
 * platform administrator reaches everything. That is why a row of another
 * organization is simply not found.
 *
 * What this class adds is only what the pages do around that scope:
 * where a new row goes, which organization a platform administrator chose to
 * look in, and that two rows joined by the API (a team and its member, a
 * customer and its device) are of one organization.
 */
final class TenantApi
{
    /** The account behind the request's token. */
    public static function actor(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AuthenticationException('Unauthenticated.', ['api-token']);
        }

        return $user;
    }

    /** True only for a platform administrator: `is_admin` and of no organization. */
    public static function isPlatform(Request $request): bool
    {
        return (bool) $request->user()?->isPlatformAdmin();
    }

    /** The organizations the actor may name: all, its own one, or none. */
    public static function organizations(): Builder
    {
        $query = Organization::query();

        Tenant::current()->constrain($query, (new Organization)->qualifyColumn('id'));

        return $query;
    }

    /**
     * The `organization` list filter (id or slug). It is a platform
     * administrator's choice only: every other account is held to its own
     * organization by the tenant scope whatever it sends, so the filter is
     * ignored. A filter that names no organization lists nothing.
     */
    public static function organizationFilter(Request $request, Builder $query): Builder
    {
        if (! self::isPlatform($request) || ! $request->filled('organization')) {
            return $query;
        }

        $value = (string) $request->query('organization');
        $id = is_numeric($value) ? (int) $value : Organization::where('slug', $value)->value('id');

        return $query->where($query->getModel()->qualifyColumn('organization_id'), (int) $id);
    }

    /**
     * The organization a row belongs to, counting the only organization of a
     * single-organization installation for a row that was never filed — the
     * same reading the tenant scope gives such a row.
     */
    public static function organizationIdOf(Model $row): ?int
    {
        return $row->organization_id === null
            ? OrganizationRegistry::current()->singleId()
            : (int) $row->organization_id;
    }

    /**
     * Refuse, on $field, rows of different organizations that the API is
     * asked to join. It is 422, and it says what a row that is not there
     * says: whether the row is of another organization or does not exist at
     * all is not told. The validation rules have refused such ids already;
     * this holds the line where the rows come from somewhere else, a path
     * parameter and a body together.
     */
    public static function assertOneOrganization(string $field, Model ...$rows): void
    {
        $ids = array_map(fn (Model $row) => self::organizationIdOf($row), $rows);

        if (count(array_unique($ids)) > 1) {
            throw ValidationException::withMessages([$field => 'That row does not exist in this organization.']);
        }
    }

    /** What an account that is held to nothing is told: 422 on organization_id. */
    public static function noOrganization(): ValidationException
    {
        return ValidationException::withMessages(['organization_id' => 'This account belongs to no organization.']);
    }

    /**
     * May this account write here? A platform administrator may, and so may
     * an account of an organization — counting the only organization of a
     * single-organization installation, to which an account filed in none
     * belongs. An account held to nothing (of no organization, where several
     * are installed) may not (ADR-006): it lists no tenant row, and every
     * write of the API is refused to it with the one answer, 422 on
     * organization_id (TenantWrite). Without that, the rows the tenant hook
     * files without a named organization — a group, an address book, an
     * account — would be written outside every organization.
     */
    public static function assertMayWrite(Request $request): void
    {
        if (! self::isPlatform($request) && Tenant::current()->organizationId() === null) {
            throw self::noOrganization();
        }
    }

    /**
     * The organization a new row (or a moved one) belongs to.
     *
     * A platform administrator names it, unless the installation has one
     * organization; otherwise 422 on organization_id, as the pages ask for a
     * choice. $inherited is the organization of the row the new one belongs
     * to (a case's customer), which stands in when nobody names one — the rule
     * OrganizationAssignment applies to a row nobody filed. Any other account is of its own organization: it may repeat that
     * id, and naming another one is refused (403) before anything is written,
     * the answer OrganizationAssignment would give a row filed elsewhere.
     */
    public static function requireOrganization(Request $request, ?int $posted, ?int $inherited = null): int
    {
        if (self::isPlatform($request)) {
            $id = $posted ?? $inherited ?? OrganizationRegistry::current()->singleId();

            if ($id === null) {
                throw self::invalid('Several organizations are installed: name the organization this row belongs to.');
            }

            $organization = OrganizationRegistry::current()->find($id);

            if ($organization === null) {
                throw self::invalid('The organization does not exist.');
            }

            if (! $organization->is_active) {
                throw self::invalid('The organization is disabled.');
            }

            return $id;
        }

        $own = Tenant::current()->organizationId();

        if ($own === null) {
            throw self::noOrganization();
        }

        if ($posted !== null && $posted !== $own) {
            throw new AuthorizationException('This row belongs to another organization.');
        }

        return $own;
    }

    private static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['organization_id' => $message]);
    }
}
