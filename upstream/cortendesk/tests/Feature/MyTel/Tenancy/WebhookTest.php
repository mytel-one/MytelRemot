<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — outbound webhooks
|--------------------------------------------------------------------------
|
| Every delivery is signed with the webhook secret; the address is checked
| against server-side request forgery both when it is saved and when it is used.
| The receivers here are private addresses on purpose: the tests run with the
| private-network switch on where a delivery must succeed, and off where the
| address itself is what is being refused.
*/

use App\Models\Role;
use App\MyTel\Livewire\Webhooks;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Webhook;
use App\MyTel\Support\SsrfGuard;
use App\MyTel\Support\WebhookDelivery;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('signs every delivery with HMAC-SHA256 over the timestamp and the body', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();
    $world = Tenancy::world();

    Webhook::create([
        'organization_id' => $world['acme']->id,
        'name' => 'Acme hook',
        'url' => 'http://127.0.0.1:9999/hook',
        'secret' => 'whsec_test_secret',
        'events' => ['support_case.created'],
        'is_active' => true,
    ]);

    $case = SupportCase::forceCreate([
        'organization_id' => $world['acme']->id,
        'customer_id' => $world['acmeCustomer']->id,
        'subject' => 'Printer will not print',
    ]);

    // A case that names no status is open from the moment it exists.
    expect($case->status)->toBe(SupportCase::OPEN)
        ->and($case->fresh()->status)->toBe(SupportCase::OPEN);

    // A header arrives as the list of its values.
    $header = fn (Request $request, string $name): string => (string) Arr::first((array) $request->header($name));

    Http::assertSent(function (Request $request) use ($world, $header): bool {
        $body = $request->body();

        return $request->url() === 'http://127.0.0.1:9999/hook'
            && $header($request, 'X-MyTel-Delivery') !== ''
            && $header($request, 'X-MyTel-Event') === 'support_case.created'
            // Signed over the timestamp and the body together, with the secret at rest.
            && $header($request, 'X-MyTel-Signature') === 'sha256='.hash_hmac('sha256', $header($request, 'X-MyTel-Timestamp').'.'.$body, 'whsec_test_secret')
            && $header($request, 'User-Agent') === 'mytel-remote-webhook/1.0'
            && $request['event'] === 'support_case.created'
            && $request['organization'] === ['id' => $world['acme']->id, 'slug' => 'acme']
            && $request['data']['subject'] === 'Printer will not print'
            && $request['data']['status'] === SupportCase::OPEN;
    });

    // The secret is encrypted at rest and never part of a payload.
    expect(str_contains((string) DB::table('webhooks')->value('secret'), 'whsec_'))->toBeFalse()
        ->and(json_encode(Webhook::first()->toArray()))->not->toContain('whsec_');
});

it('delivers nothing to a webhook that does not subscribe to the event, or that is disabled', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();
    $world = Tenancy::world();

    Webhook::create([
        'organization_id' => $world['acme']->id,
        'name' => 'Cases only',
        'url' => 'http://127.0.0.1:9999/hook',
        'secret' => 'whsec_one',
        'events' => ['support_case.updated'],
        'is_active' => true,
    ]);
    Webhook::create([
        'organization_id' => $world['acme']->id,
        'name' => 'Switched off',
        'url' => 'http://127.0.0.1:9999/off',
        'secret' => 'whsec_two',
        'events' => ['support_case.created'],
        'is_active' => false,
    ]);

    SupportCase::forceCreate([
        'organization_id' => $world['acme']->id,
        'customer_id' => $world['acmeCustomer']->id,
        'subject' => 'No signal',
    ]);

    Http::assertNothingSent();
});

it('refuses a webhook address inside a private or local network, when saved and when used', function (string $url) {
    Http::fake();
    $world = Tenancy::world();

    $webhook = Webhook::forceCreate([
        'organization_id' => $world['acme']->id,
        'name' => 'Pointing inward',
        'url' => $url,
        'secret' => 'whsec_x',
        'events' => ['support_case.created'],
        'is_active' => true,
    ]);

    expect(fn () => SsrfGuard::resolve($url))->toThrow(ValidationException::class);

    // A row that got in anyway is not delivered to: the check runs again at delivery.
    $result = app(WebhookDelivery::class)->send($webhook, WebhookDelivery::TEST_EVENT, ['ping' => true]);

    expect($result['ok'])->toBeFalse()
        ->and($result['status'])->toBeNull()
        ->and($result['error'])->toBe(__('mytel.error_webhook_host_private'));

    Http::assertNothingSent();

    expect($webhook->fresh()->last_status)->toBeNull()
        ->and($webhook->fresh()->last_delivery_at)->not->toBeNull();
})->with([
    'IPv4 loopback' => 'http://127.0.0.1:8080/hook',
    'IPv4 private, 10/8' => 'http://10.1.2.3/hook',
    'IPv4 private, 172.16/12' => 'http://172.16.5.6/hook',
    'IPv4 private, 192.168/16' => 'http://192.168.1.1/admin',
    'link-local metadata address' => 'http://169.254.169.254/latest/meta-data',
    'carrier-grade NAT' => 'http://100.64.0.1/hook',
    'the name localhost' => 'http://localhost/hook',
    'IPv6 loopback' => 'http://[::1]/hook',
    'IPv6 unique local' => 'http://[fc00::1]/hook',
    'IPv6 link-local' => 'http://[fe80::1]/hook',
    'IPv4-mapped IPv6' => 'http://[::ffff:192.168.1.1]/hook',
    'NAT64' => 'http://[64:ff9b::a00:1]/hook',
    '6to4' => 'http://[2002:c0a8:101::]/hook',
]);

it('refuses an address that is not a well-formed http or https address', function (string $url) {
    expect(fn () => SsrfGuard::resolve($url))->toThrow(ValidationException::class);
})->with([
    'another scheme' => 'ftp://8.8.8.8/incoming',
    'no host' => 'http:///hook',
    'user information in it' => 'http://user:pass@8.8.8.8/hook',
    'the unspecified address' => 'http://0.0.0.0/hook',
    'a name that resolves to nothing' => 'http://webhook-test-host.invalid/hook',
]);

it('reports the error of an address on the form field, and nothing is saved', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(Webhooks::class)
        ->set('name', 'Intranet')
        ->set('url', 'http://192.168.10.20/hook')
        ->set('events', ['support_case.created'])
        ->call('save')
        ->assertHasErrors('url')
        ->assertSet('plainSecret', null);

    expect(Webhook::count())->toBe(0);
});

it('reports what the receiver answered to a test delivery', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake(fn () => Http::response('no', 500));
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $webhook = Webhook::forceCreate([
        'organization_id' => $world['acme']->id,
        'name' => 'Broken receiver',
        'url' => 'http://127.0.0.1:9999/hook',
        'secret' => 'whsec_x',
        'events' => ['support_case.created'],
        'is_active' => true,
    ]);

    $this->actingAs($manager, 'web');

    Livewire::test(Webhooks::class)
        ->call('sendTest', $webhook->id)
        ->assertOk()
        ->assertSet('testResult.ok', false)
        ->assertSet('testResult.status', 500);

    expect($webhook->fresh()->last_status)->toBe(500)
        ->and($webhook->fresh()->last_error)->toBe('HTTP 500');

    Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));

    Livewire::test(Webhooks::class)
        ->call('sendTest', $webhook->id)
        ->assertSet('testResult.error', __('mytel.error_webhook_unreachable'));
});

it('creates a webhook from the page, shows its secret once and disables it on request', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake(fn () => Http::response('', 204));
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(Webhooks::class)
        ->call('create')
        ->set('name', 'Ticket system')
        ->set('url', 'http://127.0.0.1:9999/hook')
        ->set('events', ['support_case.created'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('plainSecret', fn (?string $secret) => is_string($secret) && str_starts_with($secret, 'whsec_'));

    $webhook = Webhook::findOrFail(Webhook::value('id'));

    expect($webhook->organization_id)->toBe($world['acme']->id)
        ->and($webhook->subscribesTo('support_case.created'))->toBeTrue()
        ->and($webhook->subscribesTo('customer.created'))->toBeFalse()
        ->and($webhook->is_active)->toBeTrue();

    // Disabled on request: it stays defined and receives nothing.
    $firstSecret = $webhook->secret;

    Livewire::test(Webhooks::class)->call('toggle', $webhook->id)->assertHasNoErrors();

    expect($webhook->fresh()->is_active)->toBeFalse();

    // Rotating the secret issues a new one and shows it once.
    Livewire::test(Webhooks::class)
        ->call('rotateSecret', $webhook->id)
        ->assertSet('plainSecret', fn (?string $secret) => is_string($secret)
            && str_starts_with($secret, 'whsec_')
            && $secret !== $firstSecret);

    expect($webhook->fresh()->secret)->not->toBe($firstSecret);

    Livewire::test(Webhooks::class)->call('closeModal')->assertSet('plainSecret', null);
});

it('keeps a webhook inside its organization', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);
    $foreign = Webhook::forceCreate([
        'organization_id' => $world['globex']->id,
        'name' => 'Globex hook',
        'url' => 'http://127.0.0.1:9999/hook',
        'secret' => 'whsec_y',
        'events' => ['support_case.created'],
        'is_active' => true,
    ]);

    $this->actingAs($manager, 'web');

    Livewire::test(Webhooks::class)->assertDontSee('Globex hook');
    Livewire::test(Webhooks::class)->call('sendTest', $foreign->id)->assertStatus(404);
    Livewire::test(Webhooks::class)->call('toggle', $foreign->id)->assertStatus(404);
    Livewire::test(Webhooks::class)->call('rotateSecret', $foreign->id)->assertStatus(404);
    Livewire::test(Webhooks::class)->call('delete', $foreign->id)->assertStatus(404);

    expect($foreign->fresh()->is_active)->toBeTrue()
        ->and($foreign->fresh()->secret)->toBe('whsec_y')
        ->and($foreign->fresh()->last_delivery_at)->toBeNull();

    Http::assertNothingSent();
});

it('bounds the delivery timeout', function () {
    expect(WebhookDelivery::timeout())->toBe(5);

    config(['mytel.webhooks.timeout' => 600]);

    expect(WebhookDelivery::timeout())->toBeLessThanOrEqual(10);

    [$timestamp, $signature] = WebhookDelivery::signature('whsec_x', '{}');

    expect($signature)->toBe('sha256='.hash_hmac('sha256', $timestamp.'.'.'{}', 'whsec_x'))
        ->and($signature)->not->toBe('sha256='.hash_hmac('sha256', '{}', 'whsec_x'));
});
