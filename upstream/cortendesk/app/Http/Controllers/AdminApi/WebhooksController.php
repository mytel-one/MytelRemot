<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\ConsoleAudit;
use App\MyTel\Api\TenantApi;
use App\MyTel\Models\Webhook;
use App\MyTel\Rules\PublicWebhookUrl;
use App\MyTel\Support\WebhookDelivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Outbound webhooks of the organization (console area `webhook`, like /webhooks). */
class WebhooksController extends AdminApiController
{
    /** GET /api/v1/webhooks — filters: search (name), is_active. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255'], 'is_active' => ['nullable', 'boolean']]);

        $webhooks = Webhook::query()
            ->when($request->filled('search'), fn (Builder $q) => $q
                ->where('name', 'like', '%'.$request->query('search').'%'))
            ->when($request->filled('is_active'), fn (Builder $q) => $q->where('is_active', $request->boolean('is_active')));

        $webhooks = $this->organizationFilter($request, $webhooks)->orderBy('name');

        return $this->paginate($request, $webhooks, fn (Webhook $webhook) => $this->serialize($webhook));
    }

    /** POST /api/v1/webhooks — the answer carries the secret once; it is not stored in clear and never shown again. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(false) + ['organization_id' => ['nullable', 'integer']]);

        $webhook = Webhook::create([
            'organization_id' => TenantApi::requireOrganization($request, $data['organization_id'] ?? null),
            'name' => $data['name'],
            'url' => $data['url'],
            'events' => array_values(array_unique($data['events'])),
            'is_active' => $data['is_active'] ?? true,
            'secret' => Webhook::generateSecret(),
        ]);

        ConsoleAudit::record('webhook.create', 'Created webhook '.$webhook->name.' (API)', 'webhook', (string) $webhook->getKey());

        return $this->created($this->serialize($webhook) + ['secret' => $webhook->secret], 'Webhook created.');
    }

    /** GET /api/v1/webhooks/{webhook}. */
    public function show(Webhook $webhook): JsonResponse
    {
        return $this->ok($this->serialize($webhook));
    }

    /** PUT /api/v1/webhooks/{webhook} — every field that is sent is set; one that is left out keeps its value. */
    public function update(Request $request, Webhook $webhook): JsonResponse
    {
        $data = $request->validate($this->rules(true) + ['organization_id' => ['prohibited']]);

        $webhook->update([
            'name' => $data['name'] ?? $webhook->name,
            'url' => $data['url'] ?? $webhook->url,
            'events' => array_key_exists('events', $data) ? array_values(array_unique($data['events'])) : $webhook->events,
            'is_active' => $data['is_active'] ?? $webhook->is_active,
        ]);

        ConsoleAudit::record('webhook.update', 'Updated webhook '.$webhook->name.' (API)', 'webhook', (string) $webhook->getKey());

        return $this->ok($this->serialize($webhook), 'Webhook updated.');
    }

    /** DELETE /api/v1/webhooks/{webhook}. */
    public function destroy(Webhook $webhook): JsonResponse
    {
        $webhook->delete();

        ConsoleAudit::record('webhook.delete', 'Deleted webhook '.$webhook->name.' (API)', 'webhook', (string) $webhook->getKey());

        return $this->ok(null, 'Webhook deleted.');
    }

    /** POST /api/v1/webhooks/{webhook}/rotate-secret — a new secret; the old one stops signing from now on. The answer carries it once. */
    public function rotateSecret(Webhook $webhook): JsonResponse
    {
        $webhook->update(['secret' => Webhook::generateSecret()]);

        ConsoleAudit::record('webhook.rotate', 'Rotated the secret of webhook '.$webhook->name.' (API)', 'webhook', (string) $webhook->getKey());

        return $this->ok($this->serialize($webhook) + ['secret' => $webhook->secret], 'Secret rotated.');
    }

    /** POST /api/v1/webhooks/{webhook}/test — deliver a signed test payload now and report what came back. */
    public function test(Webhook $webhook): JsonResponse
    {
        $delivery = app(WebhookDelivery::class)->send($webhook, WebhookDelivery::TEST_EVENT, ['ping' => true]);

        ConsoleAudit::record('webhook.test', 'Sent a test delivery to webhook '.$webhook->name.' (API)', 'webhook', (string) $webhook->getKey());

        return $this->ok(['delivery' => $delivery] + $this->serialize($webhook->fresh()), 'Test delivery sent.');
    }

    /** @return array<string, list<string|object>> */
    private function rules(bool $updating): array
    {
        $presence = $updating ? 'sometimes' : 'required';

        return [
            'name' => [$presence, 'required', 'string', 'max:255'],
            'url' => [$presence, 'required', 'string', 'max:2048', new PublicWebhookUrl],
            'events' => [$presence, 'required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in(Webhook::EVENTS)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** Never the secret: only create and rotate-secret carry it, once. @return array<string, mixed> */
    private function serialize(Webhook $webhook): array
    {
        return [
            'id' => $webhook->id,
            'organization_id' => $webhook->organization_id === null ? null : (int) $webhook->organization_id,
            'name' => $webhook->name,
            'url' => $webhook->url,
            'events' => $webhook->events,
            'is_active' => (bool) $webhook->is_active,
            'last_delivery_at' => $webhook->last_delivery_at?->toIso8601String(),
            'last_status' => $webhook->last_status === null ? null : (int) $webhook->last_status,
            'last_error' => $webhook->last_error,
            'created_at' => $webhook->created_at?->toIso8601String(),
            'updated_at' => $webhook->updated_at?->toIso8601String(),
        ];
    }
}
