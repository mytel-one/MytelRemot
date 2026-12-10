<?php

namespace App\MyTel\Models;

use App\Models\AddressBook;
use App\Models\ClientDownload;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\DeviceShare;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\Strategy;
use App\Models\User;
use App\Models\UserGroup;
use App\MyTel\Support\OrganizationSuspension;
use App\MyTel\Tenancy\OrganizationRegistry;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * An organization: the tenant every organization-scoped row belongs to (ADR-006).
 *
 * Limits live in one JSON column: max_devices and max_users are enforced when set,
 * max_concurrent_sessions and plan are recorded for the operator and the billing side.
 */
#[Fillable(['name', 'slug', 'note', 'is_active', 'labels', 'limits'])]
class Organization extends Model
{
    /** The organization every row belongs to after the migration. */
    public const DEFAULT_SLUG = 'default';

    public const DEFAULT_NAME = 'Default organization';

    /** Keys of the limits JSON. Only the first two are enforced. */
    public const LIMIT_KEYS = ['max_devices', 'max_users', 'max_concurrent_sessions', 'plan'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'labels' => 'array',
            'limits' => 'array',
            'suspension' => 'array',
            'disabled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Organization $organization): void {
            $organization->slug = self::uniqueSlug($organization->slug ?: (string) $organization->name);
        });

        // Disabling an organization cuts off its accounts and devices; enabling it gives
        // back exactly what was cut off (OrganizationSuspension).
        static::updated(function (Organization $organization): void {
            if ($organization->wasChanged('is_active')) {
                app(OrganizationSuspension::class)->sync($organization);
            }
        });

        static::saved(fn () => OrganizationRegistry::flush());
        static::deleted(fn () => OrganizationRegistry::flush());
    }

    /** A slug nobody else has: "acme", then "acme-2", "acme-3", … */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organization';
        $slug = $base;

        for ($n = 2; self::withoutGlobalScopes()->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    /** A limit that is set, or null when the organization has none for that key. */
    public function limit(string $key): ?int
    {
        $value = $this->limits[$key] ?? null;

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /** The plan recorded in the limits, when there is one. */
    public function plan(): ?string
    {
        $plan = $this->limits['plan'] ?? null;

        return is_string($plan) && $plan !== '' ? $plan : null;
    }

    /** Accounts that are not active only because their organization is disabled. */
    public function isSuspended(): bool
    {
        return ! $this->is_active && $this->suspension !== null;
    }

    /** True when no row of any kind belongs to the organization any more. */
    public function isEmpty(): bool
    {
        foreach ([
            'users', 'devices', 'device_groups', 'user_groups', 'address_books', 'roles', 'strategies',
            'invitations', 'device_shares', 'client_downloads', 'departments', 'teams', 'customers',
            'customer_notes', 'support_cases', 'webhooks',
        ] as $table) {
            if (DB::table($table)->where('organization_id', $this->getKey())->exists()) {
                return false;
            }
        }

        return true;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function deviceGroups(): HasMany
    {
        return $this->hasMany(DeviceGroup::class);
    }

    public function userGroups(): HasMany
    {
        return $this->hasMany(UserGroup::class);
    }

    public function addressBooks(): HasMany
    {
        return $this->hasMany(AddressBook::class);
    }

    /** Custom roles; the system roles are the platform's and belong to no organization. */
    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function strategies(): HasMany
    {
        return $this->hasMany(Strategy::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function deviceShares(): HasMany
    {
        return $this->hasMany(DeviceShare::class);
    }

    public function clientDownloads(): HasMany
    {
        return $this->hasMany(ClientDownload::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function supportCases(): HasMany
    {
        return $this->hasMany(SupportCase::class);
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }
}
