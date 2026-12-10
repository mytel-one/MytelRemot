<?php

namespace App\MyTel\Models;

use App\MyTel\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * An outbound webhook of an organization. Every delivery is signed with the secret
 * (HMAC-SHA256); the secret is encrypted at rest and shown in clear once, on creation.
 */
#[Fillable(['organization_id', 'name', 'url', 'secret', 'events', 'is_active'])]
#[Hidden(['secret'])]
class Webhook extends Model
{
    use BelongsToOrganization;

    public const EVENT_CASE_CREATED = 'support_case.created';

    public const EVENT_CASE_UPDATED = 'support_case.updated';

    public const EVENT_CUSTOMER_CREATED = 'customer.created';

    public const EVENT_DEVICE_PENDING = 'device.pending_approval';

    public const EVENTS = [
        self::EVENT_CASE_CREATED,
        self::EVENT_CASE_UPDATED,
        self::EVENT_CUSTOMER_CREATED,
        self::EVENT_DEVICE_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'events' => 'array',
            'secret' => 'encrypted',
            'last_delivery_at' => 'datetime',
            'last_status' => 'integer',
        ];
    }

    /** A fresh secret; only its hash of delivery signatures ever leaves the console. */
    public static function generateSecret(): string
    {
        return 'whsec_'.Str::random(48);
    }

    public function subscribesTo(string $event): bool
    {
        return in_array($event, $this->events ?? [], true);
    }

    public static function eventLabel(string $event): string
    {
        return match ($event) {
            self::EVENT_CASE_CREATED => __('mytel.event_case_created'),
            self::EVENT_CASE_UPDATED => __('mytel.event_case_updated'),
            self::EVENT_CUSTOMER_CREATED => __('mytel.event_customer_created'),
            default => __('mytel.event_device_pending'),
        };
    }
}
