<?php

namespace Tests\Feature\MyTel\Tenancy;

use App\Models\AddressBook;
use App\Models\ApiToken;
use App\Models\ClientToken;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Role;
use App\Models\User;
use App\Models\UserGroup;
use App\MyTel\Models\Customer;
use App\MyTel\Models\Organization;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Str;

/**
 * Builders for the tenancy tests.
 *
 * Every non-admin account gets a system role, so no expectation here rests on the
 * legacy standard-user default. Rows are filed into their organization explicitly:
 * the tests that depend on the automatic filing say so and create no second
 * organization before the row.
 */
final class Tenancy
{
    private static int $sequence = 0;

    public static function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public static function organization(string $name, array $attributes = []): Organization
    {
        return Organization::create(['name' => $name] + $attributes);
    }

    public static function user(Organization $organization, ?string $role = null, array $attributes = []): User
    {
        return User::factory()->create(array_filter([
            'organization_id' => $organization->getKey(),
            'role_id' => $role === null ? null : Role::where('name', $role)->value('id'),
        ], fn ($value) => $value !== null) + $attributes);
    }

    public static function device(?Organization $organization = null, ?string $id = null, array $attributes = []): Device
    {
        // A range of its own: the world below uses 710000001 and 710000002.
        $id ??= (string) (719000000 + ++self::$sequence);

        return Device::forceCreate([
            'rustdesk_id' => $id,
            'uuid' => 'uuid-'.$id,
            'hostname' => 'host-'.$id,
            'os' => 'Windows 11',
            'organization_id' => $organization?->getKey(),
        ] + $attributes);
    }

    public static function customer(Organization $organization, string $contact): Customer
    {
        return Customer::create(['organization_id' => $organization->getKey(), 'contact_person' => $contact]);
    }

    /** A shared address book owned by $owner, filed into the owner's organization. */
    public static function book(User $owner, string $name): AddressBook
    {
        return AddressBook::forceCreate([
            'guid' => (string) Str::uuid(),
            'name' => $name,
            'owner_user_id' => $owner->getKey(),
            'is_personal' => false,
            'organization_id' => $owner->organization_id,
        ]);
    }

    public static function clientToken(User $user, string $deviceId = '990000001'): string
    {
        return ClientToken::issue($user, ['id' => $deviceId])->token;
    }

    /**
     * Bearer headers for a client token of $user. The request guard remembers its user
     * for the life of the application and tests reuse one across requests, so the
     * guards are forgotten first, the way the upstream client-API tests do.
     *
     * @return array<string,string>
     */
    public static function clientHeaders(User $user, string $deviceId = '990000001'): array
    {
        app('auth')->forgetGuards();

        return self::bearer(self::clientToken($user, $deviceId));
    }

    /** @return array<string,string> */
    public static function apiPermissions(): array
    {
        return ['device' => 'rw', 'user' => 'rw', 'group' => 'rw', 'address_book' => 'rw', 'audit' => 'r'];
    }

    public static function apiToken(User $creator, ?array $permissions = null): string
    {
        [, $plain] = ApiToken::issue($creator, 'tenancy-'.Str::random(6), $permissions ?? self::apiPermissions());

        return $plain;
    }

    /** @return array<string,string> */
    public static function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'];
    }

    /**
     * Two organizations, one technician in each. Each technician is granted the device
     * group and shares the user group of the OTHER organization too, so the upstream
     * grants alone would show them everything: whatever they do not see is the tenant
     * filter's doing.
     *
     * @return array<string, mixed>
     */
    public static function world(): array
    {
        $acme = self::organization('Acme');
        $globex = self::organization('Globex');
        $acmeTech = self::user($acme, SystemRoles::TECHNICIAN);
        $globexTech = self::user($globex, SystemRoles::TECHNICIAN);

        $acmeGroup = DeviceGroup::forceCreate(['name' => 'Acme desks', 'organization_id' => $acme->getKey()]);
        $globexGroup = DeviceGroup::forceCreate(['name' => 'Globex servers', 'organization_id' => $globex->getKey()]);
        $acmeTech->deviceGroups()->attach([$acmeGroup->getKey(), $globexGroup->getKey()]);

        $userGroup = UserGroup::forceCreate(['name' => 'Support', 'organization_id' => $acme->getKey()]);
        $userGroup->users()->attach([$acmeTech->getKey(), $globexTech->getKey()]);

        return [
            'acme' => $acme,
            'globex' => $globex,
            'acmeTech' => $acmeTech,
            'globexTech' => $globexTech,
            'acmeDevice' => self::device($acme, '710000001', ['device_group_id' => $acmeGroup->getKey()]),
            'globexDevice' => self::device($globex, '710000002', ['device_group_id' => $globexGroup->getKey()]),
            'acmeCustomer' => self::customer($acme, 'Ann Acme'),
            'globexCustomer' => self::customer($globex, 'Gary Globex'),
            'acmeBook' => self::book($acmeTech, 'Acme book'),
            'globexBook' => self::book($globexTech, 'Globex book'),
        ];
    }
}
