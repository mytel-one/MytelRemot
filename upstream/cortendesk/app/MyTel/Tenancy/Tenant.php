<?php

namespace App\MyTel\Tenancy;

use App\Models\Device;
use App\Models\User;
use App\MyTel\Models\Organization;
use Illuminate\Auth\RequestGuard;
use Illuminate\Auth\TokenGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Who is acting, and which organization they are held to (ADR-006).
 *
 * The actor is read from the authentication guards on every call and never cached here:
 * the guards already remember their user, and following them is what makes a change of
 * account (sign-in, sign-out, another guard, another test) visible at once. Two states
 * are told apart for an account without an organization row: unrestricted (nobody signed
 * in, or a platform administrator) and bound to nothing (an unassigned account in an
 * installation that has several organizations, which may see no tenant row at all).
 *
 * Calls that resolve the actor run user queries of their own, so while one is in flight
 * the scope stands back; a sign-in lookup is keyed by the session and must not be filtered.
 */
class Tenant
{
    private const BINDING = 'mytel.tenant';

    private bool $resolving = false;

    public static function current(): self
    {
        $app = app();

        if (! $app->bound(self::BINDING)) {
            $app->instance(self::BINDING, new self);
        }

        return $app->make(self::BINDING);
    }

    /** The signed-in user, or null. Null also while the lookup itself is running. */
    public function user(): ?User
    {
        if ($this->resolving) {
            return null;
        }

        $this->resolving = true;

        try {
            return $this->resolve();
        } finally {
            $this->resolving = false;
        }
    }

    private function resolve(): ?User
    {
        $guard = Auth::guard();

        // A guard that answers from the request itself is consulted only once the auth
        // middleware has resolved it for the request being handled. Resolving it here
        // would read the bearer of whatever request the container still holds, and
        // cache that answer for the request to come.
        $user = $guard instanceof RequestGuard || $guard instanceof TokenGuard
            ? ($guard->hasUser() ? $guard->user() : null)
            : $guard->user();

        if ($user instanceof User) {
            return $user;
        }

        // The device endpoints are tokenless by contract: heartbeat, sysinfo and the audit
        // posts. A client that sends its bearer anyway names the organization its device
        // belongs to, so the token's user acts for exactly these endpoints and nowhere
        // else: a device joins that organization on first contact, and the audit record a
        // client of one organization posts for a device of another is refused, not stored.
        if (app()->bound('request') && request()->is('api/heartbeat', 'api/sysinfo', 'api/audit/*')) {
            return ClientTokenUser::fromRequest(request());
        }

        return null;
    }

    /** True when nothing is scoped: nobody signed in, or a platform administrator. */
    public function isUnrestricted(): bool
    {
        $user = $this->user();

        return $user === null || $user->isPlatformAdmin();
    }

    /**
     * The organization the actor is held to, or null when that is "nothing" — which is
     * either unrestricted, or an unassigned account in a multi-organization installation.
     * An unassigned account of a single-organization installation belongs to the only
     * organization there is, which is what keeps such an installation working unchanged.
     */
    public function organizationId(): ?int
    {
        if ($this->isUnrestricted()) {
            return null;
        }

        $user = $this->user();

        if ($user->organization_id !== null) {
            return (int) $user->organization_id;
        }

        return OrganizationRegistry::current()->singleId();
    }

    public function organization(): ?Organization
    {
        $id = $this->organizationId();

        return $id === null ? null : OrganizationRegistry::current()->find($id);
    }

    /**
     * Apply the organization filter to a tenant-owned model query.
     *
     * $sharedColumn marks rows the platform maintains for every organization (the system
     * roles); they stay visible next to the organization's own rows.
     */
    public function constrain(Builder $query, string $column, ?string $sharedColumn = null): void
    {
        if ($this->isUnrestricted()) {
            return;
        }

        $organizationId = $this->organizationId();

        if ($sharedColumn !== null) {
            $query->where(function (Builder $rows) use ($column, $sharedColumn, $organizationId): void {
                $rows->where($sharedColumn, true);

                if ($organizationId !== null) {
                    $rows->orWhere($column, $organizationId);
                }
            });

            return;
        }

        if ($organizationId === null) {
            // Several organizations and no organization of one's own: no tenant row
            // belongs to this account. An account itself is the one row upstream has
            // always promised to show its holder, so that stays.
            $user = $this->user();
            $key = $query->getModel()->getQualifiedKeyName();
            $ownRow = $query->getModel() instanceof User && $user !== null ? $user->getAuthIdentifier() : null;

            $query->where(function (Builder $rows) use ($key, $ownRow): void {
                $rows->whereRaw('1 = 0');

                if ($ownRow !== null) {
                    $rows->orWhere($key, $ownRow);
                }
            });

            return;
        }

        // A single-organization installation is one tenant, and its account list is the
        // whole installation's, as it always was: the platform administrators and any
        // account not filed explicitly belong to it like everybody else.
        if ($query->getModel() instanceof User && $organizationId === OrganizationRegistry::current()->singleId()) {
            $query->where(function (Builder $rows) use ($column, $organizationId): void {
                $rows->where($column, $organizationId)->orWhereNull($column);
            });

            return;
        }

        $query->where($column, $organizationId);
    }

    /**
     * Logs that name a device follow the organization of that device, deleted ones
     * included. A row whose device was never registered, is gone, or was filed in no
     * organization belongs to nobody: with one organization installed it is that
     * organization's, since there is nobody else's it could be; with several it is the
     * platform's.
     */
    public function constrainToDevices(Builder $query): void
    {
        if ($this->isUnrestricted()) {
            return;
        }

        $organizationId = $this->organizationId();

        if ($organizationId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $column = $query->getModel()->qualifyColumn('rustdesk_id');
        // Read past every scope: the question is where the device is filed, not who may open it.
        $devices = Device::withTrashed();
        $filed = (clone $devices)->where('devices.organization_id', $organizationId);

        if ($organizationId !== OrganizationRegistry::current()->singleId()) {
            $query->whereIn($column, $filed->select('devices.rustdesk_id'));

            return;
        }

        $query->where(function (Builder $rows) use ($column, $filed, $devices): void {
            $rows->whereIn($column, $filed->orWhereNull('devices.organization_id')->select('devices.rustdesk_id'))
                ->orWhereNotIn($column, $devices->select('devices.rustdesk_id'));
        });
    }

    /** Logs that name an account follow the organization of that account, by the same rule. */
    public function constrainToUsers(Builder $query): void
    {
        if ($this->isUnrestricted()) {
            return;
        }

        $organizationId = $this->organizationId();

        if ($organizationId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $column = $query->getModel()->qualifyColumn('user_id');
        $users = User::withoutGlobalScopes();
        $filed = (clone $users)->where('users.organization_id', $organizationId);

        if ($organizationId !== OrganizationRegistry::current()->singleId()) {
            $query->whereIn($column, $filed->select('users.id'));

            return;
        }

        // One tenant in the installation: its accounts are the whole installation's, and
        // a row that names none at all (a failed sign-in) is no one else's either.
        $query->where(function (Builder $rows) use ($column, $filed, $users): void {
            $rows->whereIn($column, $filed->orWhereNull('users.organization_id')->select('users.id'))
                ->orWhereNotIn($column, $users->select('users.id'))
                ->orWhereNull($column);
        });
    }
}
