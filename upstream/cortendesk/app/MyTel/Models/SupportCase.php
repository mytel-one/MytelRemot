<?php

namespace App\MyTel\Models;

use App\Models\Device;
use App\Models\User;
use App\MyTel\Support\Webhooks;
use App\MyTel\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A support case of an organization: one customer, optionally one of its devices. */
#[Fillable(['organization_id', 'customer_id', 'device_id', 'ticket_ref', 'subject', 'note', 'status', 'assignee_id'])]
class SupportCase extends Model
{
    use BelongsToOrganization;

    public const OPEN = 'open';

    public const IN_PROGRESS = 'in_progress';

    public const ON_HOLD = 'on_hold';

    public const RESOLVED = 'resolved';

    public const CLOSED = 'closed';

    public const STATUSES = [self::OPEN, self::IN_PROGRESS, self::ON_HOLD, self::RESOLVED, self::CLOSED];

    /** Statuses the support desk still has to work on. */
    public const OPEN_STATUSES = [self::OPEN, self::IN_PROGRESS, self::ON_HOLD];

    /** @var array<string,string> Status filters: the work queue and what is finished. */
    public const FILTERS = ['open', 'done'];

    /** Statuses a single filter selects directly. */
    public const FILTERABLE_STATUSES = [self::IN_PROGRESS, self::ON_HOLD, self::RESOLVED, self::CLOSED];

    /** A case opens open, from the moment it exists: before the table's default is read back. */
    protected $attributes = ['status' => self::OPEN];

    protected static function booted(): void
    {
        static::created(function (SupportCase $supportCase): void {
            Webhooks::dispatch('support_case.created', $supportCase->organization_id, $supportCase->webhookData());
        });

        static::updated(function (SupportCase $supportCase): void {
            Webhooks::dispatch('support_case.updated', $supportCase->organization_id, $supportCase->webhookData());
        });
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function statusLabel(): string
    {
        return self::labelFor((string) $this->status);
    }

    public static function labelFor(string $status): string
    {
        return match ($status) {
            self::OPEN => __('mytel.case_status_open'),
            self::IN_PROGRESS => __('mytel.case_status_in_progress'),
            self::ON_HOLD => __('mytel.case_status_on_hold'),
            self::RESOLVED => __('mytel.case_status_resolved'),
            default => __('mytel.case_status_closed'),
        };
    }

    /** @return array<string, mixed> */
    public function webhookData(): array
    {
        return [
            'id' => (int) $this->getKey(),
            'ticket_ref' => (string) $this->ticket_ref,
            'subject' => (string) $this->subject,
            'status' => (string) $this->status,
            'customer_id' => $this->customer_id === null ? null : (int) $this->customer_id,
            'device_id' => $this->device_id === null ? null : (int) $this->device_id,
            'assignee_id' => $this->assignee_id === null ? null : (int) $this->assignee_id,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
