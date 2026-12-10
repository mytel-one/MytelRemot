<?php

namespace App\MyTel\Tenancy;

use App\Models\AddressBook;
use App\Models\Device;
use App\Models\DeviceShare;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Support\DeviceRegistration;
use App\MyTel\Support\OrganizationGate;
use App\MyTel\Support\OrganizationLimits;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * What happens to a tenant-owned row when it is saved (ADR-006).
 *
 * Creating. A row with no organization takes one: the organization of the account that
 * creates it, else the organization of the row it belongs to, else the only organization
 * of a single-organization installation. Nothing an organization-bound account files can
 * end up outside its own organization, and in a single-organization installation the
 * upstream screens — which know nothing of organizations — keep working unchanged.
 *
 * Updating. An organization-bound account may only change rows of its own organization,
 * whatever id a request carries.
 */
final class OrganizationAssignment
{
    /**
     * Where a new row takes its organization from when nobody set one, after the actor's
     * own: the row it belongs to, so a row is never filed apart from its owner.
     * Model class => [column => owner model class].
     */
    private const INHERITS_FROM = [
        AddressBook::class => ['owner_user_id' => User::class],
        Device::class => ['user_id' => User::class],
        DeviceShare::class => ['device_id' => Device::class],
    ];

    public static function creating(Model $model): void
    {
        $tenant = Tenant::current();
        $unrestricted = $tenant->isUnrestricted();
        $actorOrganization = $unrestricted ? null : $tenant->organizationId();

        // A full administrator is installation-wide and never belongs to an organization.
        if ($model instanceof User && $model->is_admin) {
            $model->forceFill(['organization_id' => null, 'customer_id' => null, 'department_id' => null]);

            return;
        }

        if ($model->organization_id === null) {
            $model->organization_id = $unrestricted
                ? (self::inheritedOrganizationId($model) ?? OrganizationRegistry::current()->singleId())
                : $actorOrganization;
        }

        if ($unrestricted && $model instanceof Device && $model->organization_id === null) {
            // A device may register before the client that signed in from it ever sends a
            // bearer: the most recent valid client token issued from it names the organization.
            $model->organization_id = ClientTokenUser::organizationForDevice((string) $model->rustdesk_id);
        }

        $target = $model->organization_id === null ? null : (int) $model->organization_id;

        if (! $unrestricted && $target !== $actorOrganization) {
            throw new AuthorizationException('This row belongs to another organization.');
        }

        if ($target !== null) {
            OrganizationGate::assertActive($target);
        }

        if ($model instanceof Device) {
            DeviceRegistration::guard($model);
            self::assertDeviceOwner($model);

            return;
        }

        if ($model instanceof User) {
            OrganizationLimits::assertUsers($target);
            self::assertRoleUsable($model);
        }
    }

    public static function updating(Model $model): void
    {
        // Promoting an account to full administrator makes it installation-wide: it stops
        // belonging to an organization, the same as on creation.
        if ($model instanceof User && $model->is_admin && $model->isDirty('is_admin')) {
            $model->forceFill(['organization_id' => null, 'customer_id' => null, 'department_id' => null]);
        }

        $tenant = Tenant::current();

        if (! $tenant->isUnrestricted()) {
            $target = $model->organization_id === null ? null : (int) $model->organization_id;

            if ($target !== null && $target !== $tenant->organizationId()) {
                throw new AuthorizationException('This row belongs to another organization.');
            }
        }

        if ($model instanceof Device && $model->isDirty('user_id')) {
            self::assertDeviceOwner($model);
        }

        if ($model instanceof User) {
            self::assertRoleUsable($model);
        }
    }

    /**
     * A device's owner is an account of the device's organization, or a platform account.
     * The upstream screens pick the owner from a list the actor can see; this holds the
     * line for the paths that have no actor at all, such as a client sign-in.
     */
    protected static function assertDeviceOwner(Device $device): void
    {
        if ($device->user_id === null || $device->organization_id === null) {
            return;
        }

        $ownerOrganization = User::withoutGlobalScopes()->whereKey($device->user_id)->value('organization_id');

        if ($ownerOrganization !== null && (int) $ownerOrganization !== (int) $device->organization_id) {
            throw new AuthorizationException('The owner of this device belongs to another organization.');
        }
    }

    /** The organization of the row a new row belongs to, when it has one. */
    protected static function inheritedOrganizationId(Model $model): ?int
    {
        foreach (self::INHERITS_FROM[$model::class] ?? [] as $column => $owner) {
            $ownerId = $model->getAttribute($column);

            if ($ownerId === null) {
                continue;
            }

            $organizationId = $owner::query()->whereKey($ownerId)->value('organization_id');

            if ($organizationId !== null) {
                return (int) $organizationId;
            }
        }

        return null;
    }

    /**
     * An account can only hold a role of its own organization, or a system role the
     * platform maintains for every organization. The platform-only system role is never
     * given to an organization-bound account, whoever does the assigning.
     */
    public static function assertRoleUsable(User $user): void
    {
        // A full administrator is not held to any organization, and needs no role.
        if ($user->role_id === null || $user->is_admin) {
            return;
        }

        $role = Role::query()->find($user->role_id);
        $organizationId = self::effectiveOrganizationId($user);

        $usable = $role !== null
            && ($role->organization_id === null
                || ($organizationId !== null && (int) $role->organization_id === $organizationId))
            && ! ($organizationId !== null && SystemRoles::isPlatformOnly($role->name));

        if (! $usable) {
            throw ValidationException::withMessages([
                'role_id' => __('mytel.error_role_not_available'),
            ]);
        }
    }

    /** The organization an account belongs to, counting the only organization of a single-organization installation. */
    public static function effectiveOrganizationId(User $user): ?int
    {
        if ($user->organization_id !== null) {
            return (int) $user->organization_id;
        }

        return $user->is_admin ? null : OrganizationRegistry::current()->singleId();
    }
}
