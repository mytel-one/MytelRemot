<?php

namespace App\MyTel\Tenancy;

use App\Models\AddressBook;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\DeviceShare;
use App\Models\Role;
use App\Models\Strategy;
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
 * An account is the one row that always has one (DEF-009). The Users screen, an accepted
 * invitation and single sign-on name no organization, so an account that is not a platform
 * administrator goes to the default organization when nobody else can be named. Whatever
 * path creates it, the account limit of the organization it lands in applies.
 *
 * Updating. An organization-bound account may only change rows of its own organization,
 * whatever id a request carries, and never moves a row out of it or into another one.
 *
 * Devices. A device that is approved while filed in no organization takes one (DEF-011):
 * the approver's, else the only organization of a single-organization installation. An
 * approval that comes from a client sign-in is held to the organization of the account
 * that signed in, and a client bearer of one organization never moves a device of another
 * (DEF-010).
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

    /** What a strategy can be assigned to, by the level Strategy::PIVOTS names. */
    private const STRATEGY_TARGETS = [
        Strategy::LEVEL_DEVICE => Device::class,
        Strategy::LEVEL_USER => User::class,
        Strategy::LEVEL_DEVICE_GROUP => DeviceGroup::class,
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
                ? (self::inheritedOrganizationId($model) ?? OrganizationRegistry::current()->singleId() ?? self::lastResortOrganizationId($model))
                : ($actorOrganization ?? self::lastResortOrganizationId($model));
        }

        if ($unrestricted && $model instanceof Device && $model->organization_id === null) {
            // A device may register before the client that signed in from it ever sends a
            // bearer: the most recent valid client token issued to that machine names the
            // organization. One issued to another machine for the same id does not.
            $model->organization_id = ClientTokenUser::organizationForDevice(
                (string) $model->rustdesk_id,
                (string) ($model->uuid ?? ''),
            );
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

        if ($model instanceof AddressBook) {
            self::assertAddressBookOwner($model);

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
        $becomesAdministrator = $model instanceof User && $model->is_admin && $model->isDirty('is_admin');

        if ($becomesAdministrator) {
            $model->forceFill(['organization_id' => null, 'customer_id' => null, 'department_id' => null]);
        }

        $tenant = Tenant::current();

        if (! $tenant->isUnrestricted() && ! $becomesAdministrator) {
            $target = $model->organization_id === null ? null : (int) $model->organization_id;

            if ($target !== null && $target !== $tenant->organizationId()) {
                throw new AuthorizationException('This row belongs to another organization.');
            }

            // Filing a row is the platform's decision. An organization-bound account may
            // not move one out of its organization either, whatever id a request carries.
            if ($model->isDirty('organization_id')) {
                throw new AuthorizationException('The organization of this row is not yours to change.');
            }
        }

        if ($model instanceof Device) {
            if ($model->isDirty('user_id')) {
                self::assertDeviceOwner($model);
            }

            self::placeApprovedDevice($model);
        }

        if ($model instanceof AddressBook && $model->isDirty('owner_user_id')) {
            self::assertAddressBookOwner($model);
        }

        // A row that is filed into an organization now meets that organization's terms:
        // it must be active, and a device must find a place there.
        if ($model->isDirty('organization_id') && $model->organization_id !== null) {
            $target = (int) $model->organization_id;

            OrganizationGate::assertActive($target);

            if ($model instanceof Device) {
                OrganizationLimits::assertDevices($target);
            }
        }

        if ($model instanceof User) {
            self::assertRoleUsable($model);
        }
    }

    /**
     * An approved device belongs to an organization. One approved while filed in no
     * organization takes the approver's, else the only organization of a single-organization
     * installation; with several organizations and a platform administrator approving, it
     * stays where the approver put it — the upstream Devices screen makes the choice, and
     * nothing is filed into a tenant by accident.
     *
     * A console session or an API token always names its account. An approval with nobody
     * signed in comes from a client sign-in (DeviceEnrollment::approveIfSignedIn): the
     * account is the one that holds the most recent client token issued from this device,
     * and the device must be in that account's organization — a client that names the id of
     * another organization's pending device approves nothing, and becomes the owner of
     * nothing.
     */
    protected static function placeApprovedDevice(Device $device): void
    {
        if (! self::isBeingApproved($device)) {
            return;
        }

        $tenant = Tenant::current();

        if ($device->organization_id === null) {
            $device->organization_id = $tenant->isUnrestricted()
                ? OrganizationRegistry::current()->singleId()
                : $tenant->organizationId();
        }

        if ($tenant->user() !== null) {
            return;
        }

        $account = ClientTokenUser::signedInAccount((string) $device->rustdesk_id);

        if ($account === null || $account->organization_id === null) {
            return;
        }

        if ($device->organization_id === null) {
            $device->organization_id = (int) $account->organization_id;
        } elseif ((int) $device->organization_id !== (int) $account->organization_id) {
            throw new AuthorizationException('This device belongs to another organization.');
        }
    }

    /** True when this save takes a pending device out of quarantine. */
    protected static function isBeingApproved(Device $device): bool
    {
        return $device->isDirty('status')
            && $device->status === Device::STATUS_ACTIVE
            && $device->getOriginal('status') === Device::STATUS_PENDING;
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

    /**
     * An address book's owner is an account of the book's organization, or a platform
     * account. The upstream forms pick the owner from a list the actor can see, and the
     * automation API checks only that the account exists — so this holds the line.
     */
    protected static function assertAddressBookOwner(AddressBook $book): void
    {
        if ($book->owner_user_id === null || $book->organization_id === null) {
            return;
        }

        $ownerOrganization = User::withoutGlobalScopes()->whereKey($book->owner_user_id)->value('organization_id');

        if ($ownerOrganization !== null && (int) $ownerOrganization !== (int) $book->organization_id) {
            throw new AuthorizationException('The owner of this address book belongs to another organization.');
        }
    }

    /**
     * A strategy is assigned to devices, accounts and device groups through tables that
     * carry no organization and are written past every model event (Strategy::assignTo).
     * The assignment is held to one organization all the same: an organization-bound
     * account assigns only what it can see, to a strategy it can see; and the strategy of
     * an organization is never attached to a row of another, whoever does it.
     */
    public static function assertStrategyTarget(string $level, int $targetId, ?int $strategyId): void
    {
        $target = self::STRATEGY_TARGETS[$level] ?? null;

        if ($target === null) {
            return;
        }

        if (! Tenant::current()->isUnrestricted()) {
            if (! $target::query()->whereKey($targetId)->exists()
                || ($strategyId !== null && ! Strategy::query()->whereKey($strategyId)->exists())) {
                throw new AuthorizationException('This row belongs to another organization.');
            }

            return;
        }

        $targetOrganization = $target::withoutGlobalScopes()->whereKey($targetId)->value('organization_id');
        $strategyOrganization = $strategyId === null
            ? null
            : Strategy::withoutGlobalScopes()->whereKey($strategyId)->value('organization_id');

        if ($targetOrganization !== null && $strategyOrganization !== null
            && (int) $targetOrganization !== (int) $strategyOrganization) {
            throw new AuthorizationException('This row belongs to another organization.');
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
     * Where a row goes when no organization could be derived for it. An account that is
     * not a platform administrator always has one: the default organization (DEF-009).
     * Every other row stays the platform's until a platform administrator assigns it.
     */
    protected static function lastResortOrganizationId(Model $model): ?int
    {
        return $model instanceof User ? OrganizationRegistry::current()->defaultId() : null;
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
