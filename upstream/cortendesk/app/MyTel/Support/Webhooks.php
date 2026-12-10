<?php

namespace App\MyTel\Support;

use App\MyTel\Jobs\DeliverWebhook;
use App\MyTel\Models\Webhook;

/**
 * Fans an event out to the active webhooks of one organization that subscribe to it.
 *
 * Rows the platform owns (no organization) have nobody to notify. Deliveries go through
 * the queue, so an installation decides with QUEUE_CONNECTION whether they run inline
 * or on a worker; a delivery never throws back into the action that caused it.
 */
final class Webhooks
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function dispatch(string $event, ?int $organizationId, array $data): void
    {
        if ($organizationId === null) {
            return;
        }

        $ids = Webhook::withoutGlobalScopes()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->whereJsonContains('events', $event)
            ->pluck('id');

        foreach ($ids as $id) {
            DeliverWebhook::dispatch((int) $id, $event, $data);
        }
    }
}
