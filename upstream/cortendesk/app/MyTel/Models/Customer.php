<?php

namespace App\MyTel\Models;

use App\Models\Device;
use App\Models\User;
use App\MyTel\Support\Webhooks;
use App\MyTel\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A customer of an organization: the company supported, with its devices and contacts. */
#[Fillable(['organization_id', 'company', 'contact_person', 'email', 'phone', 'note', 'labels', 'account_manager_id', 'is_active'])]
class Customer extends Model
{
    use BelongsToOrganization;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'labels' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Customer $customer): void {
            Webhooks::dispatch('customer.created', $customer->organization_id, $customer->webhookData());
        });

        // The link columns carry no foreign key (like the upstream core tables), so they
        // are cleared here; the pivot rows go with the customer through their own keys.
        static::deleting(function (Customer $customer): void {
            DB::table('users')->where('customer_id', $customer->getKey())->update(['customer_id' => null]);
            DB::table('devices')->where('customer_id', $customer->getKey())->update(['customer_id' => null]);
        });
    }

    /** Name shown wherever the customer is listed: the company, else the contact person. */
    public function displayName(): string
    {
        return (string) ($this->company !== null && $this->company !== '' ? $this->company : $this->contact_person);
    }

    /** @return array<string, mixed> */
    public function webhookData(): array
    {
        return [
            'id' => (int) $this->getKey(),
            'company' => (string) $this->company,
            'contact_person' => (string) $this->contact_person,
            'email' => (string) $this->email,
        ];
    }

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function devices(): BelongsToMany
    {
        return $this->belongsToMany(Device::class, 'customer_device')->withTimestamps();
    }

    public function technicians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'customer_technician')->withTimestamps();
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'customer_team')->withTimestamps();
    }

    public function supportCases(): HasMany
    {
        return $this->hasMany(SupportCase::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(CustomerNote::class);
    }
}
