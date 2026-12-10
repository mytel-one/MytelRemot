<?php

namespace App\MyTel\Jobs;

use App\MyTel\Models\Webhook;
use App\MyTel\Support\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Delivers one event to one webhook; the outcome is recorded on the webhook row. */
class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public int $webhookId,
        public string $event,
        public array $data,
    ) {}

    public function handle(WebhookDelivery $delivery): void
    {
        $webhook = Webhook::withoutGlobalScopes()->find($this->webhookId);

        // Disabled or deleted between the event and the delivery: nothing is sent.
        if ($webhook !== null && $webhook->is_active) {
            $delivery->send($webhook, $this->event, $this->data);
        }
    }
}
