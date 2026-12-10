<?php

namespace App\MyTel\Tenancy;

use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Support\Facades\DB;

/**
 * The role catalogue: the matrices every installation starts with.
 *
 * Seeded once by the migration and again — without overwriting anything — by
 * OrganizationSeeder. The roles are platform rows (`is_system`): every organization sees
 * them and gives them to its own accounts, and only a platform administrator can change
 * them, on the upstream Roles screen. An organization that needs something else creates
 * its own role, which stays inside that organization.
 *
 * Two areas are closed to organization-bound accounts by the code, not only by these
 * matrices: `setting` is never granted to them, and the platform-only role is never given
 * to them (User::consoleAllows, OrganizationAssignment::assertRoleUsable).
 */
final class SystemRoles
{
    public const SUPER_ADMINISTRATOR = 'super administrator';

    public const ADMINISTRATOR = 'administrator';

    public const ORGANIZATION_ADMINISTRATOR = 'organization administrator';

    public const SUPPORT_MANAGER = 'support manager';

    public const TECHNICIAN = 'technician';

    public const CUSTOMER = 'customer';

    public const READ_ONLY_AUDITOR = 'read-only auditor';

    /** Roles that describe the platform itself; an organization-bound account never holds one. */
    public const PLATFORM_ONLY = [self::SUPER_ADMINISTRATOR];

    /** name => ['description' => string, 'permissions' => array<string, string>] */
    public const CATALOGUE = [
        self::SUPER_ADMINISTRATOR => [
            'description' => 'Everything, including installation-wide settings. Platform level only.',
            'permissions' => [
                'device' => 'rw', 'user' => 'rw', 'group' => 'rw', 'address_book' => 'rw', 'audit' => 'rw',
                'strategy' => 'rw', 'setting' => 'rw', 'token' => 'rw', 'organization' => 'rw',
                'customer' => 'rw', 'support_case' => 'rw', 'team' => 'rw', 'webhook' => 'rw',
            ],
        ],
        self::ADMINISTRATOR => [
            'description' => 'Everything, including installation-wide settings, without the platform administrator flag.',
            'permissions' => [
                'device' => 'rw', 'user' => 'rw', 'group' => 'rw', 'address_book' => 'rw', 'audit' => 'rw',
                'strategy' => 'rw', 'setting' => 'rw', 'token' => 'rw', 'organization' => 'rw',
                'customer' => 'rw', 'support_case' => 'rw', 'team' => 'rw', 'webhook' => 'rw',
            ],
        ],
        self::ORGANIZATION_ADMINISTRATOR => [
            'description' => 'Full control inside the organization. Installation-wide settings stay closed.',
            'permissions' => [
                'device' => 'rw', 'user' => 'rw', 'group' => 'rw', 'address_book' => 'rw', 'audit' => 'rw',
                'strategy' => 'rw', 'setting' => 'none', 'token' => 'rw', 'organization' => 'rw',
                'customer' => 'rw', 'support_case' => 'rw', 'team' => 'rw', 'webhook' => 'rw',
            ],
        ],
        self::SUPPORT_MANAGER => [
            'description' => 'Runs the support desk: staff, teams, customers, cases and the devices and groups of the organization.',
            'permissions' => [
                'device' => 'rw', 'user' => 'rw', 'group' => 'rw', 'address_book' => 'rw', 'audit' => 'rw',
                'strategy' => 'rw', 'setting' => 'none', 'token' => 'none', 'organization' => 'rw',
                'customer' => 'rw', 'support_case' => 'rw', 'team' => 'rw', 'webhook' => 'rw',
            ],
        ],
        self::TECHNICIAN => [
            'description' => 'Works the assigned customers and cases with their devices.',
            'permissions' => [
                'device' => 'rw', 'user' => 'none', 'group' => 'none', 'address_book' => 'rw', 'audit' => 'r',
                'strategy' => 'none', 'setting' => 'none', 'token' => 'none', 'organization' => 'none',
                'customer' => 'r', 'support_case' => 'rw', 'team' => 'none', 'webhook' => 'none',
            ],
        ],
        self::CUSTOMER => [
            'description' => 'A customer contact: own devices and address book, own cases.',
            'permissions' => [
                'device' => 'rw', 'user' => 'none', 'group' => 'none', 'address_book' => 'rw', 'audit' => 'r',
                'strategy' => 'none', 'setting' => 'none', 'token' => 'none', 'organization' => 'none',
                'customer' => 'r', 'support_case' => 'rw', 'team' => 'none', 'webhook' => 'none',
            ],
        ],
        self::READ_ONLY_AUDITOR => [
            'description' => 'Sees everything inside the organization and changes nothing.',
            'permissions' => [
                'device' => 'r', 'user' => 'r', 'group' => 'r', 'address_book' => 'r', 'audit' => 'r',
                'strategy' => 'r', 'setting' => 'none', 'token' => 'none', 'organization' => 'r',
                'customer' => 'r', 'support_case' => 'r', 'team' => 'r', 'webhook' => 'r',
            ],
        ],
    ];

    /** @return list<string> */
    public static function names(): array
    {
        return array_keys(self::CATALOGUE);
    }

    /** The permission matrix of a system role, every console area filled in. @return array<string, string> */
    public static function permissions(string $name): array
    {
        return Role::normalizePermissions(self::CATALOGUE[$name]['permissions'] ?? []);
    }

    public static function isPlatformOnly(string $name): bool
    {
        return in_array($name, self::PLATFORM_ONLY, true);
    }

    /**
     * Insert every system role that does not exist yet. A role that already carries the
     * name is left exactly as it is — an administrator may have tuned the matrix, and an
     * installation that had a role of that name before keeps it as its own.
     */
    public static function ensure(): void
    {
        foreach (self::CATALOGUE as $name => $definition) {
            if (DB::table('roles')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('roles')->insert([
                'name' => $name,
                'description' => $definition['description'],
                'permissions' => json_encode(self::permissions($name), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'require_two_factor' => false,
                'organization_id' => null,
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
