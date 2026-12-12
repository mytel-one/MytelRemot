<?php

namespace App\MyTel\Livewire\Concerns;

use App\Livewire\Concerns\AuthorizesConsole;
use App\Models\Role;
use App\MyTel\Models\Organization;
use App\MyTel\Tenancy\OrganizationRegistry;
use App\MyTel\Tenancy\SystemRoles;
use App\MyTel\Tenancy\Tenant;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

/**
 * Where a MyTel screen looks, and where its new rows go (ADR-006).
 *
 * An organization-bound account works inside its own organization and has no say in
 * the matter: nothing it posts can move the screen to another organization. A platform
 * administrator stands outside the organizations, sees them all, and may pick one; new
 * rows then need that choice, unless the installation has only one organization.
 */
trait WorksInOrganization
{
    use AuthorizesConsole;

    /** Organization a platform administrator picked, as its id; '' = every organization. Ignored for every other account. */
    #[Url(except: '')]
    public string $organization = '';

    /** @var array{tone: string, text: string}|null */
    public ?array $notice = null;

    protected function isPlatform(): bool
    {
        return (bool) Auth::user()?->isPlatformAdmin();
    }

    /** @return Collection<int, Organization> */
    protected function organizations(): Collection
    {
        return $this->isPlatform() ? Organization::orderBy('name')->get() : collect();
    }

    private function pickedOrganizationId(): ?int
    {
        return $this->isPlatform() && $this->organization !== '' && is_numeric($this->organization)
            ? (int) $this->organization
            : null;
    }

    /**
     * The organization in view: the actor's own, the one a platform administrator
     * picked, or the only one of a single-organization installation. Null = several
     * organizations and no pick.
     */
    protected function targetOrganizationId(): ?int
    {
        if (! $this->isPlatform()) {
            return Tenant::current()->organizationId();
        }

        return $this->pickedOrganizationId() ?? OrganizationRegistry::current()->singleId();
    }

    /**
     * The organization new rows belong to. A platform administrator who has picked
     * nothing — or an organization that does not exist — is asked to pick one.
     */
    protected function requireOrganization(): int
    {
        $organizationId = $this->targetOrganizationId();

        if ($organizationId === null || OrganizationRegistry::current()->find($organizationId) === null) {
            throw ValidationException::withMessages(['organization' => __('mytel.error_choose_organization')]);
        }

        return $organizationId;
    }

    /** Hold a tenant-owned query to the organization in view: the actor's own, or the one a platform administrator picked. */
    protected function inPickedOrganization(Builder $query): Builder
    {
        $organizationId = $this->targetOrganizationId();

        return $organizationId === null ? $query : $query->where($query->getModel()->qualifyColumn('organization_id'), $organizationId);
    }

    /**
     * The customer this account is a contact of, when the account is not allowed to
     * manage customers: such an account only ever sees its own customer's rows.
     */
    protected function ownCustomerId(): ?int
    {
        $user = Auth::user();

        return $user?->customer_id !== null && ! $user->consoleAllows('customer', 'rw')
            ? (int) $user->customer_id
            : null;
    }

    /**
     * Roles this account may hand out: never the platform-only one, and never more
     * than the account holds itself, area by area. A role of another organization is
     * not in the list at all — the query only returns roles the account can see.
     *
     * @return Collection<int, Role>
     */
    protected function grantableRoles(): Collection
    {
        $actor = Auth::user();

        return Role::orderBy('name')->get()->filter(function (Role $role) use ($actor): bool {
            if (SystemRoles::isPlatformOnly($role->name)) {
                return false;
            }

            foreach (Role::normalizePermissions((array) $role->permissions) as $resource => $level) {
                if (Permissions::rank($level) > Permissions::rank($this->isPlatform() ? 'rw' : ($actor?->consoleLevel($resource) ?? 'none'))) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    protected function notify(string $text, string $tone = 'success'): void
    {
        $this->notice = ['tone' => $tone, 'text' => $text];
    }

    /**
     * What an empty list is, so that the list can say so: `filtered` when the search box
     * (`public string $search`) finds nothing, `empty` when there is nothing at all, and ''
     * when the list is not empty. A list with more than a search box overrides this.
     */
    protected function listState(bool $isEmpty): string
    {
        if (! $isEmpty) {
            return '';
        }

        // A list without a search box (the webhooks) does not declare the property.
        return isset($this->search) && $this->search !== '' ? 'filtered' : 'empty';
    }
}
