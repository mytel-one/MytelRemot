<?php

namespace App\Models;

use App\MyTel\Tenancy\BelongsToOrganization;
use App\MyTel\Tenancy\SystemRoles;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A delegated admin role (PLAN D4): a named permission matrix over the console
 * areas, assigned to users through `users.role_id`.
 *
 * A role answers "which screens and which verbs", never "which rows". Device
 * and address-book visibility stays with the existing scoping helpers
 * (Device::scopeVisibleTo, User::accessibleDeviceGroupIds, …), so granting
 * `device: rw` to a user with no device-group access still shows them nothing.
 *
 * `is_admin` remains the super-admin flag and always outranks any role; role
 * administration itself is reserved to it.
 *
 * A role belongs to an organization, which may define its own, or to the platform:
 * the system roles (`is_system`) are defined once and shared with every organization.
 */
#[Fillable(['name', 'description', 'permissions', 'require_two_factor'])]
class Role extends Model
{
    use BelongsToOrganization;

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'require_two_factor' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Configured level for a console area (none|r|rw); unknown => none. */
    public function levelFor(string $resource): string
    {
        $level = $this->permissions[$resource] ?? 'none';

        return in_array($level, Permissions::LEVELS, true) ? $level : 'none';
    }

    public function allows(string $resource, string $required = 'r'): bool
    {
        return Permissions::satisfies($this->levelFor($resource), $required);
    }

    /**
     * The shipped definition of the system role this row is, or null. A row is a
     * system role only when the platform flagged it so (`is_system`) and it still
     * carries the name of the catalogue: a role a customer created and happens to
     * call "technician" is that customer's own, and so is one an administrator renamed.
     *
     * @return array{description: string, permissions: array<string, string>}|null
     */
    public function systemDefinition(): ?array
    {
        if (! $this->is_system || ! isset(SystemRoles::CATALOGUE[(string) $this->name])) {
            return null;
        }

        return SystemRoles::CATALOGUE[$this->name];
    }

    /**
     * The name a reader sees. The system roles are stored in English and are read
     * from the catalogs of the console language; every other role keeps the name
     * its author gave it, in the language it was written in. What is stored never
     * changes: the editor and the audit trail go on using `name`.
     */
    public function displayName(): string
    {
        if ($this->systemDefinition() === null) {
            return $this->name;
        }

        // Written out key by key: the language check only counts the keys it can read.
        return match ($this->name) {
            SystemRoles::SUPER_ADMINISTRATOR => __('roles.system_super_administrator'),
            SystemRoles::ADMINISTRATOR => __('roles.system_administrator'),
            SystemRoles::ORGANIZATION_ADMINISTRATOR => __('roles.system_organization_administrator'),
            SystemRoles::SUPPORT_MANAGER => __('roles.system_support_manager'),
            SystemRoles::TECHNICIAN => __('roles.system_technician'),
            SystemRoles::CUSTOMER => __('roles.system_customer'),
            SystemRoles::READ_ONLY_AUDITOR => __('roles.system_read_only_auditor'),
        };
    }

    /**
     * The description a reader sees: that of the catalog for a system role whose
     * stored text is still the shipped one. An administrator who reworded it keeps
     * that wording, as the author of a custom role keeps theirs.
     */
    public function displayDescription(): ?string
    {
        $definition = $this->systemDefinition();

        if ($definition === null || (string) $this->description !== $definition['description']) {
            return $this->description;
        }

        return match ($this->name) {
            SystemRoles::SUPER_ADMINISTRATOR => __('roles.system_super_administrator_description'),
            SystemRoles::ADMINISTRATOR => __('roles.system_administrator_description'),
            SystemRoles::ORGANIZATION_ADMINISTRATOR => __('roles.system_organization_administrator_description'),
            SystemRoles::SUPPORT_MANAGER => __('roles.system_support_manager_description'),
            SystemRoles::TECHNICIAN => __('roles.system_technician_description'),
            SystemRoles::CUSTOMER => __('roles.system_customer_description'),
            SystemRoles::READ_ONLY_AUDITOR => __('roles.system_read_only_auditor_description'),
        };
    }

    /**
     * Fill in missing console areas as "none" and drop unknown keys. Called on
     * every save so a role stored before a resource existed fails closed.
     *
     * @param  array<string,mixed>  $permissions
     * @return array<string,string>
     */
    public static function normalizePermissions(array $permissions): array
    {
        return Permissions::normalize($permissions, Permissions::CONSOLE_RESOURCES);
    }
}
