<?php

namespace App\MyTel\Support;

use App\MyTel\Tenancy\OrganizationRegistry;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The limits of an organization, enforced where a row comes into existence.
 *
 * They are checked by the model hooks, so they hold for every path — the MyTel screens,
 * the upstream Users screen, invitations, the admin API, a client registering a device.
 * A refusal is a validation error on `organization`, which the console forms show in
 * place and the APIs answer as a 422 with a message that names the limit.
 */
final class OrganizationLimits
{
    /** The user limit once reached, or null while the organization may still add users. */
    public static function usersReached(?int $organizationId): ?int
    {
        return self::reached($organizationId, 'max_users', DB::table('users'));
    }

    /** The device limit once reached, or null while the organization may still register devices. */
    public static function devicesReached(?int $organizationId): ?int
    {
        return self::reached($organizationId, 'max_devices', DB::table('devices')->whereNull('deleted_at'));
    }

    public static function assertUsers(?int $organizationId): void
    {
        if (($limit = self::usersReached($organizationId)) !== null) {
            throw ValidationException::withMessages([
                'organization' => __('mytel.error_user_limit_reached', ['limit' => $limit]),
            ]);
        }
    }

    public static function assertDevices(?int $organizationId): void
    {
        if (($limit = self::devicesReached($organizationId)) !== null) {
            throw ValidationException::withMessages([
                'organization' => __('mytel.error_device_limit_reached', ['limit' => $limit]),
            ]);
        }
    }

    private static function reached(?int $organizationId, string $key, QueryBuilder $rows): ?int
    {
        if ($organizationId === null) {
            return null;
        }

        $limit = OrganizationRegistry::current()->find($organizationId)?->limit($key);

        if ($limit === null) {
            return null;
        }

        return $rows->where('organization_id', $organizationId)->count() >= $limit ? $limit : null;
    }
}
