<?php

namespace App\MyTel\Livewire;

use App\Models\ConsoleAudit;
use App\MyTel\Livewire\Concerns\WorksInOrganization;
use App\MyTel\Models\Webhook;
use App\MyTel\Rules\PublicWebhookUrl;
use App\MyTel\Support\WebhookDelivery;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Outbound webhooks of the organization (console area `webhook`). */
class Webhooks extends Component
{
    use WorksInOrganization;

    public bool $showModal = false;

    public ?int $editing = null;

    public string $name = '';

    public string $url = '';

    /** @var list<string> */
    public array $events = [];

    public bool $is_active = true;

    /** The secret in clear, for the moment it is created or rotated. */
    public ?string $plainSecret = null;

    /** @var array{ok: bool, status: ?int, error: ?string, delivery: string, duration_ms: int}|null */
    public ?array $testResult = null;

    public function mount(): void
    {
        $this->authorizeConsole('webhook');
    }

    public function create(): void
    {
        $this->authorizeConsole('webhook', 'rw');

        $this->resetForm();
        $this->events = Webhook::EVENTS;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeConsole('webhook', 'rw');

        $webhook = Webhook::findOrFail($id);

        $this->resetForm();
        $this->editing = $webhook->getKey();
        $this->name = (string) $webhook->name;
        $this->url = (string) $webhook->url;
        $this->events = (array) ($webhook->events ?? []);
        $this->is_active = (bool) $webhook->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorizeConsole('webhook', 'rw');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'string', 'max:2048', new PublicWebhookUrl],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => [Rule::in(Webhook::EVENTS)],
            'is_active' => ['boolean'],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'url' => $validated['url'],
            'events' => array_values(array_unique($validated['events'])),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        if ($this->editing !== null) {
            Webhook::findOrFail($this->editing)->update($attributes);
            $this->plainSecret = null;
            $action = 'webhook.update';
        } else {
            $webhook = Webhook::create($attributes + [
                'organization_id' => $this->requireOrganization(),
                'secret' => Webhook::generateSecret(),
            ]);
            $this->editing = $webhook->getKey();
            $this->plainSecret = $webhook->secret;
            $action = 'webhook.create';
        }

        ConsoleAudit::record($action, 'Saved webhook '.$attributes['name'], 'webhook', (string) $this->editing);

        $this->notify(__('mytel.webhook_saved'));
        $this->showModal = false;
    }

    /** Enable or disable; a disabled webhook stays defined and receives nothing. */
    public function toggle(int $id): void
    {
        $this->authorizeConsole('webhook', 'rw');

        $webhook = Webhook::findOrFail($id);
        $wasActive = (bool) $webhook->is_active;
        $webhook->update(['is_active' => ! $wasActive]);

        ConsoleAudit::record('webhook.update', ($wasActive ? 'Disabled' : 'Enabled').' webhook '.$webhook->name, 'webhook', (string) $webhook->getKey());

        $this->notify($wasActive ? __('mytel.webhook_disabled') : __('mytel.webhook_enabled'));
    }

    /** A new secret; the old one stops signing from this moment on. */
    public function rotateSecret(int $id): void
    {
        $this->authorizeConsole('webhook', 'rw');

        $webhook = Webhook::findOrFail($id);
        $webhook->update(['secret' => Webhook::generateSecret()]);

        ConsoleAudit::record('webhook.rotate', 'Rotated the secret of webhook '.$webhook->name, 'webhook', (string) $webhook->getKey());

        $this->plainSecret = $webhook->secret;
        $this->testResult = null;
    }

    /** Deliver a signed test payload now and report what came back. */
    public function sendTest(int $id): void
    {
        $this->authorizeConsole('webhook', 'rw');

        $webhook = Webhook::findOrFail($id);

        $this->testResult = app(WebhookDelivery::class)->send($webhook, WebhookDelivery::TEST_EVENT, ['ping' => true]);

        ConsoleAudit::record('webhook.test', 'Sent a test delivery to webhook '.$webhook->name, 'webhook', (string) $webhook->getKey());
    }

    public function delete(int $id): void
    {
        $this->authorizeConsole('webhook', 'rw');

        $webhook = Webhook::findOrFail($id);
        $webhook->delete();

        ConsoleAudit::record('webhook.delete', 'Deleted webhook '.$webhook->name, 'webhook', (string) $webhook->getKey());

        $this->plainSecret = null;
        $this->testResult = null;
        $this->notify(__('mytel.webhook_deleted'));
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'name', 'url', 'events', 'is_active');
        $this->is_active = true;
        $this->plainSecret = null;
        $this->testResult = null;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.mytel.webhooks', [
            'webhooks' => $this->inPickedOrganization(Webhook::query())->orderBy('name')->limit(200)->get(),
            'events' => Webhook::EVENTS,
            'organizations' => $this->organizations(),
            'canManage' => $this->consoleAllows('webhook', 'rw'),
        ]);
    }
}
