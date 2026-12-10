<?php

/*
|--------------------------------------------------------------------------
| API-001 — the resources of /api/v1 and what each one does
|--------------------------------------------------------------------------
|
| One test per resource: what a call creates, what it refuses, and what the
| console page does in the same place (ADR-006 pages: /organizations,
| /departments, /teams, /customers, /support-cases, /webhooks).
*/

use App\Models\Device;
use App\Models\Invitation;
use App\Models\User;
use App\MyTel\Models\Customer;
use App\MyTel\Models\CustomerNote;
use App\MyTel\Models\Department;
use App\MyTel\Models\Organization;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\MyTel\Api\ApiWorld;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('creates an organization, reads it by id and by slug, updates it, suspends and restores it, and deletes it only when it is empty', function () {
    $token = ApiWorld::token(User::factory()->admin()->create());

    $created = ApiWorld::call($this, 'POST', '/api/v1/organizations', $token, [
        'name' => 'Umbrella', 'labels' => [' priority ', 'priority', 'EU'], 'limits' => ['max_users' => 25, 'plan' => 'Business'],
    ])->assertCreated()->assertJsonPath('message', 'Organization created.');

    $id = $created->json('data.id');

    expect($created->json('data.slug'))->toBe('umbrella')
        ->and($created->json('data.labels'))->toBe(['priority', 'EU'])
        ->and($created->json('data.limits'))->toBe(['max_devices' => null, 'max_users' => 25, 'max_concurrent_sessions' => null, 'plan' => 'Business'])
        ->and($created->json('data.is_active'))->toBeTrue()->and($created->json('data.is_suspended'))->toBeFalse()
        ->and($created->json('data.users_count'))->toBe(0)->and($created->json('data.devices_count'))->toBe(0);

    $organization = Organization::findOrFail($id);
    Tenancy::user($organization, SystemRoles::TECHNICIAN, ['username' => 'umbrella.one']);
    Tenancy::user($organization, SystemRoles::TECHNICIAN, ['username' => 'umbrella.two']);
    Tenancy::device($organization, '710000010');

    foreach ([$id, 'umbrella'] as $key) {
        ApiWorld::call($this, 'GET', "/api/v1/organizations/$key", $token)->assertOk()
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.users_count', 2)->assertJsonPath('data.devices_count', 1);
    }

    ApiWorld::call($this, 'PUT', "/api/v1/organizations/$id", $token, ['name' => 'Umbrella Corp', 'note' => 'Renamed'])
        ->assertOk()->assertJsonPath('data.name', 'Umbrella Corp')->assertJsonPath('data.limits.max_users', 25);

    // A limit below what the organization has would not hold.
    ApiWorld::call($this, 'PUT', "/api/v1/organizations/$id", $token, ['limits' => ['max_users' => 1]])
        ->assertStatus(422)->assertJsonValidationErrors('limits.max_users');

    // The slug is fixed once the organization exists.
    ApiWorld::call($this, 'PUT', "/api/v1/organizations/$id", $token, ['slug' => 'other'])->assertStatus(422)->assertJsonValidationErrors('slug');

    ApiWorld::call($this, 'PUT', "/api/v1/organizations/$id", $token, ['limits' => null, 'labels' => null])
        ->assertOk()->assertJsonPath('data.limits.max_users', null)->assertJsonPath('data.labels', null);

    // Disabling cuts off its accounts and devices; enabling gives back exactly that.
    ApiWorld::call($this, 'POST', "/api/v1/organizations/$id/disable", $token)->assertOk()->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.is_suspended', true)->assertJsonPath('message', 'Organization disabled.');

    expect(User::where('organization_id', $id)->where('is_active', true)->count())->toBe(0)
        ->and(Device::withTrashed()->where('organization_id', $id)->whereNull('deleted_at')->count())->toBe(0);

    ApiWorld::call($this, 'POST', "/api/v1/organizations/$id/enable", $token)->assertOk()->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.is_suspended', false);

    expect(User::where('organization_id', $id)->where('is_active', true)->count())->toBe(2)
        ->and(Device::where('organization_id', $id)->count())->toBe(1);

    ApiWorld::call($this, 'DELETE', "/api/v1/organizations/$id", $token)->assertStatus(422)->assertJsonPath('code', 422);

    $default = (int) Organization::where('slug', Organization::DEFAULT_SLUG)->value('id');

    ApiWorld::call($this, 'DELETE', "/api/v1/organizations/$default", $token)->assertStatus(422)->assertJsonPath('code', 422);

    $empty = ApiWorld::call($this, 'POST', '/api/v1/organizations', $token, ['name' => 'Prestige'])->assertCreated()->json('data.id');

    ApiWorld::call($this, 'DELETE', "/api/v1/organizations/$empty", $token)->assertOk()->assertJsonPath('message', 'Organization deleted.');
    ApiWorld::call($this, 'GET', "/api/v1/organizations/$empty", $token)->assertNotFound();

    expect(Organization::find($empty))->toBeNull()->and(Organization::find($id))->not->toBeNull();
});

it('files departments under a parent, refuses a cycle and a parent of another organization, and moves members up on delete', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);
    $acme = $world['acme']->getKey();

    $parent = ApiWorld::call($this, 'POST', '/api/v1/departments', $token, ['name' => 'Head office', 'organization_id' => $acme])
        ->assertCreated()->assertJsonPath('data.organization_id', $acme)->assertJsonPath('data.members_count', 0)->json('data.id');

    $child = ApiWorld::call($this, 'POST', '/api/v1/departments', $token, ['name' => 'Reception', 'parent_id' => $parent, 'organization_id' => $acme])
        ->assertCreated()->assertJsonPath('data.parent_id', $parent)->json('data.id');

    ApiWorld::call($this, 'PUT', "/api/v1/departments/$child", $token, ['parent_id' => $child])
        ->assertStatus(422)->assertJsonValidationErrors('parent_id');
    ApiWorld::call($this, 'PUT', "/api/v1/departments/$parent", $token, ['parent_id' => $child])
        ->assertStatus(422)->assertJsonValidationErrors('parent_id');
    ApiWorld::call($this, 'POST', '/api/v1/departments', $token, [
        'name' => 'Mixed', 'organization_id' => $acme, 'parent_id' => $world['globexDepartment']->getKey(),
    ])->assertStatus(422)->assertJsonValidationErrors('parent_id');

    ApiWorld::call($this, 'PUT', "/api/v1/departments/$child", $token, ['name' => 'Front desk', 'note' => 'Level 1'])
        ->assertOk()->assertJsonPath('data.name', 'Front desk')->assertJsonPath('data.parent_id', $parent);

    $member = Tenancy::user($world['acme'], SystemRoles::TECHNICIAN, ['username' => 'desk.tech']);
    $member->forceFill(['department_id' => $child])->save();

    ApiWorld::call($this, 'GET', "/api/v1/departments/$child", $token)->assertOk()->assertJsonPath('data.members_count', 1);
    ApiWorld::call($this, 'GET', '/api/v1/departments?parent_id=root', $token)->assertOk()
        ->assertJsonPath('total', 3);   // Head office, Acme desks and Globex desks: every top-level department

    ApiWorld::call($this, 'DELETE', "/api/v1/departments/$child", $token)->assertOk()->assertJsonPath('message', 'Department deleted.');

    expect($member->fresh()->department_id)->toBe($parent)->and(Department::find($child))->toBeNull();
});

it("manages a team's members and the customers it serves", function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);
    $acme = $world['acme']->getKey();

    $team = ApiWorld::call($this, 'POST', '/api/v1/teams', $token, ['name' => 'Support', 'note' => 'First line', 'organization_id' => $acme])
        ->assertCreated()->json('data');

    expect($team['members'])->toBe([])->and($team['customers'])->toBe([])->and($team['members_count'])->toBe(0);

    $id = $team['id'];

    $added = ApiWorld::call($this, 'POST', "/api/v1/teams/$id/members", $token, ['user_id' => $world['acmeUser']->getKey()])
        ->assertOk()->assertJsonPath('message', 'Member added.')->json('data');

    expect($added['members'])->toBe([['id' => $world['acmeUser']->getKey(), 'username' => 'acme.tech']])
        ->and($added['members_count'])->toBe(1);

    // Adding a member already in the team changes nothing.
    ApiWorld::call($this, 'POST', "/api/v1/teams/$id/members", $token, ['user_id' => $world['acmeUser']->getKey()])
        ->assertOk()->assertJsonPath('data.members_count', 1);

    ApiWorld::call($this, 'POST', "/api/v1/teams/$id/members", $token, ['user_id' => $world['globexAdmin']->getKey()])
        ->assertStatus(422)->assertJsonValidationErrors('user_id');

    ApiWorld::call($this, 'POST', "/api/v1/teams/$id/customers", $token, ['customer_id' => $world['acmeCustomer']->getKey()])
        ->assertOk()->assertJsonPath('data.customers.0.id', $world['acmeCustomer']->getKey())->assertJsonPath('data.customers_count', 1);

    ApiWorld::call($this, 'POST', "/api/v1/teams/$id/customers", $token, ['customer_id' => $world['globexCustomer']->getKey()])
        ->assertStatus(422)->assertJsonValidationErrors('customer_id');

    ApiWorld::call($this, 'DELETE', "/api/v1/teams/$id/customers/{$world['acmeCustomer']->getKey()}", $token)
        ->assertOk()->assertJsonPath('data.customers', []);
    ApiWorld::call($this, 'DELETE', "/api/v1/teams/$id/members/{$world['acmeUser']->getKey()}", $token)
        ->assertOk()->assertJsonPath('data.members', []);

    ApiWorld::call($this, 'PUT', "/api/v1/teams/$id", $token, ['name' => 'Support EMEA'])
        ->assertOk()->assertJsonPath('data.name', 'Support EMEA')->assertJsonPath('data.note', 'First line');

    ApiWorld::call($this, 'DELETE', "/api/v1/teams/$id", $token)->assertOk()->assertJsonPath('message', 'Team deleted.');
    ApiWorld::call($this, 'GET', "/api/v1/teams/$id", $token)->assertNotFound();

    expect(Team::find($id))->toBeNull();
});

it('manages a customer with its notes and its devices', function () {
    $world = ApiWorld::world();
    $platform = $world['platform'];
    $token = ApiWorld::token($platform);
    $acme = $world['acme']->getKey();

    $created = ApiWorld::call($this, 'POST', '/api/v1/customers', $token, [
        'contact_person' => 'Bob Builder', 'company' => 'Build Co', 'labels' => ['vip', 'vip', ' EU '],
        'email' => 'bob@build.example', 'account_manager_id' => $world['acmeUser']->getKey(), 'organization_id' => $acme,
    ])->assertCreated()->assertJsonPath('message', 'Customer created.');

    $id = $created->json('data.id');

    expect($created->json('data.display_name'))->toBe('Build Co')->and($created->json('data.labels'))->toBe(['vip', 'EU'])
        ->and($created->json('data.is_active'))->toBeTrue()->and($created->json('data.devices_count'))->toBe(0)
        ->and($created->json('data.account_manager'))->toBe(['id' => $world['acmeUser']->getKey(), 'username' => 'acme.tech']);

    $first = ApiWorld::call($this, 'POST', "/api/v1/customers/$id/notes", $token, ['body' => '  Called back.  '])
        ->assertCreated()->assertJsonPath('data.body', 'Called back.')->json('data');
    $second = ApiWorld::call($this, 'POST', "/api/v1/customers/$id/notes", $token, ['body' => 'Second call.'])->assertCreated()->json('data');

    expect($first['author'])->toBe(['id' => $platform->getKey(), 'username' => 'platform.admin']);

    // Newest first.
    ApiWorld::call($this, 'GET', "/api/v1/customers/$id/notes", $token)->assertOk()
        ->assertJsonPath('data.0.id', $second['id'])->assertJsonPath('data.1.id', $first['id']);

    $device = $world['acmeDevice'];

    ApiWorld::call($this, 'POST', "/api/v1/customers/$id/devices", $token, ['device_id' => $device->getKey()])
        ->assertOk()->assertJsonPath('data.rustdesk_id', '710000001')->assertJsonPath('message', 'Device assigned.');
    ApiWorld::call($this, 'POST', "/api/v1/customers/$id/devices", $token, ['device_id' => $device->getKey()])->assertOk();

    expect($device->fresh()->customer_id)->toBe($id);

    $devices = ApiWorld::call($this, 'GET', "/api/v1/customers/$id/devices", $token)->assertOk();

    expect($devices->json('data.0.id'))->toBe($device->getKey())->and($devices->json('data.0.platform'))->toBeString();

    ApiWorld::call($this, 'GET', "/api/v1/customers/$id", $token)->assertOk()->assertJsonPath('data.devices_count', 1);

    ApiWorld::call($this, 'POST', "/api/v1/customers/$id/devices", $token, ['device_id' => $world['globexDevice']->getKey()])
        ->assertStatus(422)->assertJsonValidationErrors('device_id');

    // A disabled device stays assigned and can be unassigned.
    ApiWorld::call($this, 'POST', "/api/v1/devices/{$device->getKey()}/disable", $token)->assertOk();

    ApiWorld::call($this, 'DELETE', "/api/v1/customers/$id/devices/{$device->getKey()}", $token)
        ->assertOk()->assertJsonPath('message', 'Device unassigned.');
    ApiWorld::call($this, 'DELETE', "/api/v1/customers/$id/devices/{$device->getKey()}", $token)->assertStatus(404);

    expect($device->fresh()->customer_id)->toBeNull();

    ApiWorld::call($this, 'POST', "/api/v1/customers/$id/disable", $token)->assertOk()->assertJsonPath('data.is_active', false);
    ApiWorld::call($this, 'POST', "/api/v1/customers/$id/enable", $token)->assertOk()->assertJsonPath('data.is_active', true);

    ApiWorld::call($this, 'PUT', "/api/v1/customers/$id", $token, ['note' => 'Key account', 'contact_person' => 'Robert Builder'])
        ->assertOk()->assertJsonPath('data.note', 'Key account')->assertJsonPath('data.contact_person', 'Robert Builder')
        ->assertJsonPath('data.company', 'Build Co');
    ApiWorld::call($this, 'PUT', "/api/v1/customers/$id", $token, ['organization_id' => $acme])->assertStatus(422);

    ApiWorld::call($this, 'DELETE', "/api/v1/customers/$id", $token)->assertOk()->assertJsonPath('message', 'Customer deleted.');

    expect(Customer::find($id))->toBeNull()->and(CustomerNote::where('customer_id', $id)->count())->toBe(0);
});

it('keeps a support case to its customer and its devices, and tells the organization its webhooks', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);
    $customer = $world['acmeCustomer'];

    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake(fn () => Http::response('', 204));

    $created = ApiWorld::call($this, 'POST', '/api/v1/support-cases', $token, [
        'customer_id' => $customer->getKey(), 'subject' => 'Printer will not print', 'note' => 'Paper jam',
    ])->assertCreated()->assertJsonPath('message', 'Support case created.');

    $id = $created->json('data.id');

    expect($created->json('data.status'))->toBe('open')->and($created->json('data.is_open'))->toBeTrue()
        ->and($created->json('data.customer'))->toBe(['id' => $customer->getKey(), 'company' => null, 'contact_person' => 'Ann Acme'])
        ->and($created->json('data.device'))->toBeNull()->and($created->json('data.assignee'))->toBeNull();

    // The device of a case is assigned to the customer of the case.
    ApiWorld::call($this, 'POST', '/api/v1/support-cases', $token, [
        'customer_id' => $customer->getKey(), 'subject' => 'Other device', 'device_id' => $world['globexDevice']->getKey(),
    ])->assertStatus(422)->assertJsonValidationErrors('device_id');

    $withDevice = ApiWorld::call($this, 'POST', '/api/v1/support-cases', $token, [
        'customer_id' => $customer->getKey(), 'subject' => 'Reception PC', 'device_id' => $world['acmeDevice']->getKey(),
        'status' => 'in_progress', 'assignee_id' => $world['acmeUser']->getKey(), 'ticket_ref' => 'INC-7',
    ])->assertCreated()->json('data');

    expect($withDevice['device']['rustdesk_id'])->toBe('710000001')
        ->and($withDevice['assignee'])->toBe(['id' => $world['acmeUser']->getKey(), 'username' => 'acme.tech'])
        ->and($withDevice['status'])->toBe('in_progress')->and($withDevice['is_open'])->toBeTrue();

    ApiWorld::call($this, 'PUT', "/api/v1/support-cases/$id", $token, ['status' => 'resolved'])
        ->assertOk()->assertJsonPath('data.status', 'resolved')->assertJsonPath('data.is_open', false)
        ->assertJsonPath('data.subject', 'Printer will not print');

    // Four cases in the installation: one of each organization's from the world (both open), the first
    // (resolved) and the second (in progress).
    ApiWorld::call($this, 'GET', '/api/v1/support-cases', $token)->assertOk()->assertJsonPath('total', 4);
    ApiWorld::call($this, 'GET', '/api/v1/support-cases?filter=open', $token)->assertOk()->assertJsonPath('total', 3);
    ApiWorld::call($this, 'GET', '/api/v1/support-cases?filter=done', $token)->assertOk()->assertJsonPath('total', 1);
    ApiWorld::call($this, 'GET', '/api/v1/support-cases?status=resolved', $token)->assertOk()->assertJsonPath('total', 1);
    ApiWorld::call($this, 'GET', '/api/v1/support-cases?customer_id='.$customer->getKey(), $token)->assertOk()->assertJsonPath('total', 3);
    ApiWorld::call($this, 'GET', '/api/v1/support-cases?device_id='.$world['acmeDevice']->getKey(), $token)->assertOk()->assertJsonPath('total', 1);
    ApiWorld::call($this, 'GET', '/api/v1/support-cases?search=reception', $token)->assertOk()->assertJsonPath('total', 1);
    ApiWorld::call($this, 'GET', '/api/v1/support-cases?filter=bogus', $token)->assertStatus(422);

    // The organization's webhook was told about each new case, with a signature.
    Http::assertSent(function (Request $request): bool {
        return $request->header('X-MyTel-Event') === ['support_case.created']
            && str_starts_with($request->header('X-MyTel-Signature')[0], 'sha256=')
            && $request->url() === 'http://127.0.0.1:9999/hook';
    });

    ApiWorld::call($this, 'DELETE', "/api/v1/support-cases/$id", $token)->assertOk();
    ApiWorld::call($this, 'GET', "/api/v1/support-cases/$id", $token)->assertNotFound();

    expect(SupportCase::count())->toBe(3);
});

it('creates a webhook and shows its secret once, rotates it, and tries it', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    // One answer for every delivery, from the first row of the world on, until the test
    // changes its mind. A sequence would not do: every delivery of the test — the ones
    // the console sends on its own account included — takes the next answer in turn.
    $answer = fn () => Http::response('', 204);
    Http::fake(function () use (&$answer) {
        return $answer();
    });

    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);

    $created = ApiWorld::call($this, 'POST', '/api/v1/webhooks', $token, [
        'name' => 'ERP', 'url' => 'http://127.0.0.1:9999/erp', 'events' => ['support_case.created', 'customer.created'],
        'organization_id' => $world['acme']->getKey(),
    ])->assertCreated()->assertJsonPath('message', 'Webhook created.');

    $id = $created->json('data.id');
    $secret = $created->json('data.secret');
    $row = Webhook::findOrFail($id);

    expect($secret)->toStartWith('whsec_')->and($row->getRawOriginal('secret'))->not->toBe($secret)
        ->and($created->json('data.events'))->toBe(['support_case.created', 'customer.created'])
        ->and($created->json('data.is_active'))->toBeTrue()->and($created->json('data.last_status'))->toBeNull();

    ApiWorld::call($this, 'GET', "/api/v1/webhooks/$id", $token)->assertOk()->assertJsonMissingPath('data.secret');
    expect(ApiWorld::call($this, 'GET', '/api/v1/webhooks', $token)->getContent())->not->toContain($secret);

    $rotated = ApiWorld::call($this, 'POST', "/api/v1/webhooks/$id/rotate-secret", $token)
        ->assertOk()->assertJsonPath('message', 'Secret rotated.')->json('data.secret');

    expect($rotated)->toStartWith('whsec_')->not->toBe($secret)
        ->and(Webhook::findOrFail($id)->getRawOriginal('secret'))->not->toBe($row->getRawOriginal('secret'));

    $test = ApiWorld::call($this, 'POST', "/api/v1/webhooks/$id/test", $token)
        ->assertOk()->assertJsonPath('message', 'Test delivery sent.')->json('data');

    expect($test['delivery']['ok'])->toBeTrue()->and($test['delivery']['status'])->toBe(204)
        ->and($test['delivery']['error'])->toBeNull()->and($test['delivery']['delivery'])->toBeString()
        ->and($test['delivery']['duration_ms'])->toBeInt()->and($test['last_status'])->toBe(204)
        ->and($test['last_delivery_at'])->toBeString();

    // Signed with the secret that was just rotated, over "<timestamp>.<body>".
    Http::assertSent(fn (Request $request) => $request->header('X-MyTel-Event') === ['ping']
        && $request->url() === 'http://127.0.0.1:9999/erp'
        && $request->header('X-MyTel-Signature')[0] === 'sha256='.hash_hmac(
            'sha256', $request->header('X-MyTel-Timestamp')[0].'.'.$request->body(), $rotated,
        ));

    // From here on the receiver refuses.
    $answer = fn () => Http::response('no', 500);

    ApiWorld::call($this, 'POST', "/api/v1/webhooks/$id/test", $token)->assertOk()
        ->assertJsonPath('data.delivery.ok', false)->assertJsonPath('data.delivery.status', 500)
        ->assertJsonPath('data.delivery.error', 'HTTP 500')->assertJsonPath('data.last_error', 'HTTP 500');

    ApiWorld::call($this, 'PUT', "/api/v1/webhooks/$id", $token, ['is_active' => false, 'name' => 'ERP (paused)'])
        ->assertOk()->assertJsonPath('data.is_active', false)->assertJsonPath('data.name', 'ERP (paused)');
    ApiWorld::call($this, 'PUT', "/api/v1/webhooks/$id", $token, ['events' => []])->assertStatus(422);

    ApiWorld::call($this, 'DELETE', "/api/v1/webhooks/$id", $token)->assertOk()->assertJsonPath('message', 'Webhook deleted.');

    expect(Webhook::find($id))->toBeNull();
});

it('subscribes a webhook to every event the console sends, and to no other name', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);

    // The names are the model's; the document must say the same (OpenApiContractTest).
    expect(Webhook::EVENTS)->toBe(['support_case.created', 'support_case.updated', 'customer.created', 'device.pending_approval']);

    foreach (Webhook::EVENTS as $event) {
        ApiWorld::call($this, 'POST', '/api/v1/webhooks', $token, [
            'name' => $event, 'url' => 'http://127.0.0.1:9999/hook', 'events' => [$event],
            'organization_id' => $world['acme']->getKey(),
        ])->assertCreated()->assertJsonPath('data.events', [$event]);
    }

    // A name the document once had, and the console never sends.
    ApiWorld::call($this, 'POST', '/api/v1/webhooks', $token, [
        'name' => 'Old name', 'url' => 'http://127.0.0.1:9999/hook', 'events' => ['device.pending'],
        'organization_id' => $world['acme']->getKey(),
    ])->assertStatus(422)->assertJsonValidationErrors('events.0');

    expect(Webhook::count())->toBe(6);   // one per event, and the world's two
});

it('refuses a webhook address inside a private network, and sends nothing to it', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);

    Http::fake();

    // The range check is on by default: the loopback address is refused, on the field, and nothing is saved.
    ApiWorld::call($this, 'POST', '/api/v1/webhooks', $token, [
        'name' => 'Inside', 'url' => 'http://127.0.0.1:9999/inside', 'events' => ['support_case.created'],
        'organization_id' => $world['acme']->getKey(),
    ])->assertStatus(422)->assertJsonValidationErrors('url');

    ApiWorld::call($this, 'POST', '/api/v1/webhooks', $token, [
        'name' => 'Not http', 'url' => 'ftp://example.com/hook', 'events' => ['support_case.created'],
        'organization_id' => $world['acme']->getKey(),
    ])->assertStatus(422)->assertJsonValidationErrors('url');

    expect(Webhook::count())->toBe(2);   // the world's two, and not one more

    Http::assertNothingSent();
});

it('creates an invitation with its link once, and revokes it', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);
    $acme = $world['acme']->getKey();

    $created = ApiWorld::call($this, 'POST', '/api/v1/invitations', $token, [
        'email' => 'new.tech@example.com', 'username' => 'new.tech', 'name' => 'New Tech', 'organization_id' => $acme,
    ])->assertCreated()->assertJsonPath('message', 'Invitation created.');

    $id = $created->json('data.id');
    $url = $created->json('data.accept_url');
    $plain = basename(parse_url($url, PHP_URL_PATH) ?: '');

    expect($created->json('data.status'))->toBe('pending')->and($created->json('data.organization_id'))->toBe($acme)
        ->and($created->json('data.is_admin'))->toBeFalse()->and($created->json('data.invited_by.username'))->toBe('platform.admin')
        ->and($created->json('data.mail_sent'))->toBeBool()->and($created->json('data.expires_at'))->toBeString();

    // Only the hash of the link's token is stored, and no list carries the token.
    expect($plain)->toStartWith('inv_')->and(Invitation::findOrFail($id)->token_hash)->toBe(hash('sha256', $plain))
        ->and(Invitation::findValid($plain)?->getKey())->toBe($id);

    // The world's two invitations (both still pending) and the new one.
    $list = ApiWorld::call($this, 'GET', '/api/v1/invitations', $token)->assertOk()->assertJsonPath('total', 3);

    expect($list->getContent())->not->toContain($plain);

    ApiWorld::call($this, 'POST', '/api/v1/invitations', $token, [
        'email' => 'admin@example.com', 'username' => 'admin.in.waiting', 'is_admin' => true, 'organization_id' => $acme,
    ])->assertStatus(422)->assertJsonValidationErrors('is_admin');

    ApiWorld::call($this, 'POST', '/api/v1/invitations', $token, [
        'email' => 'new.tech@example.com', 'username' => 'other', 'organization_id' => $acme,
    ])->assertStatus(422)->assertJsonValidationErrors('email');

    ApiWorld::call($this, 'DELETE', "/api/v1/invitations/$id", $token)->assertOk()
        ->assertJsonPath('data.revoked', true)->assertJsonPath('message', 'Invitation revoked.');

    expect(Invitation::find($id))->toBeNull()->and(Invitation::findValid($plain))->toBeNull();

    ApiWorld::call($this, 'DELETE', "/api/v1/invitations/$id", $token)->assertNotFound();

    // What is left is the world's, both still pending.
    ApiWorld::call($this, 'GET', '/api/v1/invitations', $token)->assertOk()->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.username', 'globex.invite');
    ApiWorld::call($this, 'GET', '/api/v1/invitations?status=expired', $token)->assertOk()->assertJsonPath('total', 0);
    ApiWorld::call($this, 'GET', '/api/v1/invitations?status=bogus', $token)->assertStatus(422);
});

it('lists recent and open sessions from the audit records, newest first', function () {
    $token = ApiWorld::token(ApiWorld::world()['platform']);

    $recent = ApiWorld::call($this, 'GET', '/api/v1/sessions', $token)->assertOk()->assertJsonPath('total', 3)->json('data');

    expect(collect($recent)->pluck('rustdesk_id')->all())->toBe(['710000002', '710000001', '710000001'])
        ->and(array_keys($recent[0]))->toBe([
            'id', 'rustdesk_id', 'from_peer', 'from_name', 'conn_type', 'conn_type_label', 'path', 'transport', 'ip',
            'session_id', 'started_at', 'closed_at', 'duration_seconds', 'disconnecting',
        ])
        ->and($recent[0]['conn_type'])->toBe(0)->and($recent[0]['conn_type_label'])->toBe('Remote Control')
        ->and($recent[0]['closed_at'])->toBeString()->and($recent[0]['duration_seconds'])->toBeInt();

    // The middle row is Acme's session that was never closed.
    expect($recent[1]['closed_at'])->toBeNull()->and($recent[1]['duration_seconds'])->toBeGreaterThanOrEqual(0);

    $active = ApiWorld::call($this, 'GET', '/api/v1/sessions/active', $token)->assertOk()->assertJsonPath('total', 1)->json('data');

    expect($active[0]['rustdesk_id'])->toBe('710000001')->and($active[0]['closed_at'])->toBeNull();

    foreach ([
        '?id=710000001' => 2, '?peer=700000009' => 3, '?conn_type=0' => 3, '?action=new' => 3,
        '?date_from=2100-01-01' => 0, '?date_from=2000-01-01' => 3, '?path=relay' => 0, '?path=unknown' => 3,
    ] as $query => $total) {
        expect(ApiWorld::call($this, 'GET', '/api/v1/sessions'.$query, $token)->assertOk()->json('total'))->toBe($total, $query);
    }

    ApiWorld::call($this, 'GET', '/api/v1/sessions?date_from=not-a-date', $token)->assertStatus(422);
    ApiWorld::call($this, 'GET', '/api/v1/sessions?conn_type=x', $token)->assertStatus(422);
    ApiWorld::call($this, 'GET', '/api/v1/sessions/active?action=new', $token)->assertStatus(422);

    expect(DB::table('audit_connections')->count())->toBe(3);
});
