<?php

/*
|--------------------------------------------------------------------------
| API-004 — what a write leaves behind
|--------------------------------------------------------------------------
|
| An update sets each field that is sent and keeps one that is left out: a
| field sent as null is cleared, and a field that is not in the body keeps
| its value. A write that is refused changes nothing, and nothing of it
| reaches the audit record. A DELETE body is read, or the request is refused.
| These are the regressions of the first two reviews of this branch (the ones
| about a token's grant are in TokensApiTest and AuthorizationTest), and of
| what else a write could leave behind on a peer: its tags and its id.
*/

use App\Models\AddressBookRule;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\Tag;
use App\MyTel\Models\Customer;
use App\MyTel\Models\Department;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use Tests\Feature\MyTel\Api\ApiWorld;

it('clears the fields an update sends as null and keeps the ones it leaves out', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);
    $id = fn (string $key): int => (int) $world[$key]->getKey();

    // A customer with every field filled.
    $customer = ApiWorld::call($this, 'POST', '/api/v1/customers', $token, [
        'organization_id' => $id('acme'), 'company' => 'Acme Corp', 'contact_person' => 'Ann Acme',
        'email' => 'ann@acme.test', 'phone' => '+1 555 0100', 'note' => 'Calls on Mondays.',
        'labels' => ['priority'], 'account_manager_id' => $id('acmeUser'),
    ])->assertCreated()->json('data');

    // One field sent: the others are as they were.
    $response = ApiWorld::call($this, 'PUT', '/api/v1/customers/'.$customer['id'], $token, ['note' => 'Calls on Tuesdays.'])->assertOk();

    expect($response->json('data.company'))->toBe('Acme Corp')
        ->and($response->json('data.email'))->toBe('ann@acme.test')
        ->and($response->json('data.phone'))->toBe('+1 555 0100')
        ->and($response->json('data.note'))->toBe('Calls on Tuesdays.')
        ->and($response->json('data.labels'))->toBe(['priority'])
        ->and($response->json('data.account_manager.id'))->toBe($id('acmeUser'));

    // Every nullable field as null: cleared, in the answer and in the row.
    $response = ApiWorld::call($this, 'PUT', '/api/v1/customers/'.$customer['id'], $token, [
        'company' => null, 'email' => null, 'phone' => null, 'note' => null, 'labels' => null, 'account_manager_id' => null,
    ])->assertOk()->assertJsonPath('message', 'Customer updated.');

    expect($response->json('data.contact_person'))->toBe('Ann Acme')
        ->and($response->json('data.account_manager'))->toBeNull()
        ->and($response->json('data.is_active'))->toBeTrue();

    $row = Customer::findOrFail($customer['id']);

    foreach (['company', 'email', 'phone', 'note', 'labels', 'account_manager_id'] as $field) {
        expect($response->json('data.'.$field))->toBeNull("customers.{$field} in the answer")
            ->and($row->getAttribute($field))->toBeNull("customers.{$field} in the row");
    }

    // A department under one, with a note.
    $department = ApiWorld::call($this, 'POST', '/api/v1/departments', $token, [
        'organization_id' => $id('acme'), 'name' => 'Front desks', 'note' => 'Second floor', 'parent_id' => $id('acmeDepartment'),
    ])->assertCreated()->json('data');

    ApiWorld::call($this, 'PUT', '/api/v1/departments/'.$department['id'], $token, ['name' => 'Reception desks'])->assertOk()
        ->assertJsonPath('data.note', 'Second floor')->assertJsonPath('data.parent_id', $id('acmeDepartment'));

    ApiWorld::call($this, 'PUT', '/api/v1/departments/'.$department['id'], $token, ['parent_id' => null, 'note' => null])
        ->assertOk()->assertJsonPath('data.name', 'Reception desks');

    $row = Department::findOrFail($department['id']);

    expect($row->parent_id)->toBeNull()->and($row->note)->toBeNull()->and($row->name)->toBe('Reception desks');

    // A team's note.
    ApiWorld::call($this, 'PUT', '/api/v1/teams/'.$id('acmeTeam'), $token, ['note' => 'Serves Acme.'])->assertOk()
        ->assertJsonPath('data.note', 'Serves Acme.');
    ApiWorld::call($this, 'PUT', '/api/v1/teams/'.$id('acmeTeam'), $token, ['note' => null])->assertOk()
        ->assertJsonPath('data.note', null)->assertJsonPath('data.name', 'Acme team');

    expect(Team::findOrFail($id('acmeTeam'))->note)->toBeNull();

    // A case with its device, its reference, its note and its assignee.
    $case = ApiWorld::call($this, 'POST', '/api/v1/support-cases', $token, [
        'customer_id' => $id('acmeCustomer'), 'device_id' => $id('acmeDevice'), 'ticket_ref' => 'INC-7',
        'subject' => 'Printer will not print', 'note' => 'Toner replaced.', 'assignee_id' => $id('acmeUser'),
    ])->assertCreated()->json('data');

    ApiWorld::call($this, 'PUT', '/api/v1/support-cases/'.$case['id'], $token, ['status' => 'in_progress'])->assertOk()
        ->assertJsonPath('data.ticket_ref', 'INC-7')->assertJsonPath('data.assignee_id', $id('acmeUser'));

    $response = ApiWorld::call($this, 'PUT', '/api/v1/support-cases/'.$case['id'], $token, [
        'device_id' => null, 'ticket_ref' => null, 'note' => null, 'assignee_id' => null,
    ])->assertOk()->assertJsonPath('message', 'Support case updated.');

    $row = SupportCase::findOrFail($case['id']);

    expect($response->json('data.device'))->toBeNull()->and($response->json('data.assignee'))->toBeNull()
        ->and($row->device_id)->toBeNull()->and($row->ticket_ref)->toBeNull()
        ->and($row->note)->toBeNull()->and($row->assignee_id)->toBeNull()
        ->and($row->subject)->toBe('Printer will not print')->and($row->status)->toBe('in_progress')
        ->and($row->customer_id)->toBe($id('acmeCustomer'));

    // A webhook keeps what the body does not name.
    ApiWorld::call($this, 'PUT', '/api/v1/webhooks/'.$id('acmeWebhook'), $token, ['is_active' => false])->assertOk()
        ->assertJsonPath('data.url', 'http://127.0.0.1:9999/hook')
        ->assertJsonPath('data.events', ['support_case.created'])->assertJsonPath('data.is_active', false);
});

it('refuses on a peer the tags of another book, and keeps its tags as they were', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);
    $theirs = Tag::forceCreate(['address_book_id' => $world['globexBook']->getKey(), 'name' => 'Globex tag', 'color' => 0]);
    $book = '/api/v1/address-books/'.$world['acmeBook']->getKey();
    $path = $book.'/peers/'.$world['acmePeer']->getKey();

    // A tag of another organization's book, alone or next to one of this book; and one that is no tag at all.
    foreach ([[$theirs->getKey()], [$theirs->getKey(), $world['acmeTag']->getKey()], [999999]] as $tags) {
        ApiWorld::call($this, 'PUT', $path, $token, ['tag_ids' => $tags])->assertStatus(422)->assertJsonValidationErrors('tag_ids');
    }

    ApiWorld::call($this, 'PUT', $path, $token, ['tag_ids' => ['abc']])->assertStatus(422)->assertJsonValidationErrors('tag_ids.0');

    ApiWorld::call($this, 'POST', $book.'/peers', $token, ['rustdesk_id' => '710000009', 'tag_ids' => [$theirs->getKey()]])
        ->assertStatus(422)->assertJsonValidationErrors('tag_ids');

    // Nothing of that was written.
    expect($world['acmePeer']->fresh()->tag_ids)->toBeNull()
        ->and($world['acmeBook']->entries()->count())->toBe(1)
        ->and(ConsoleAudit::where('action', 'address-book.peer-update')->count())->toBe(0);

    // The book's own tag, named twice, is one tag; null takes every tag off.
    ApiWorld::call($this, 'PUT', $path, $token, ['tag_ids' => [$world['acmeTag']->getKey(), $world['acmeTag']->getKey()]])->assertOk()
        ->assertJsonPath('data.tags', [(int) $world['acmeTag']->getKey()]);
    ApiWorld::call($this, 'PUT', $path, $token, ['tag_ids' => null])->assertOk()->assertJsonPath('data.tags', []);

    expect(ConsoleAudit::where('action', 'address-book.peer-update')->count())->toBe(2);
});

it('adds no peer whose id is already in the book, and moves no peer onto the id of another', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);
    $book = '/api/v1/address-books/'.$world['acmeBook']->getKey();
    $taken = $world['acmePeer']->rustdesk_id;

    // The page refuses the id; so does the route, for a token that may change the book as well.
    ApiWorld::call($this, 'POST', $book.'/peers', $token, ['rustdesk_id' => $taken, 'alias' => 'Twice'])
        ->assertStatus(409)->assertExactJson(ApiWorld::error(409, 'Peer already in this address book.'));

    expect($world['acmeBook']->entries()->count())->toBe(1)
        ->and(ConsoleAudit::where('action', 'address-book.peer-add')->count())->toBe(0);

    $second = ApiWorld::call($this, 'POST', $book.'/peers', $token, ['rustdesk_id' => '710000009'])->assertCreated()->json('data');
    $path = $book.'/peers/'.$second['id'];

    ApiWorld::call($this, 'PUT', $path, $token, ['rustdesk_id' => $taken])->assertStatus(422)->assertJsonValidationErrors('rustdesk_id');

    // Its own id is not another peer's.
    ApiWorld::call($this, 'PUT', $path, $token, ['rustdesk_id' => '710000009', 'alias' => 'Reception 2'])->assertOk()
        ->assertJsonPath('data.rustdesk_id', '710000009');

    expect($world['acmeBook']->entries()->count())->toBe(2);
});

it('refuses a subject sent as null on a rule about a user or a group, and changes nothing', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);
    $id = fn (string $key): int => (int) $world[$key]->getKey();

    $rule = AddressBookRule::forceCreate([
        'address_book_id' => $world['acmeBook']->getKey(), 'subject_type' => 'user',
        'subject_id' => $id('acmeUser'), 'permission' => AddressBookRule::PERM_READ,
    ]);
    $path = '/api/v1/address-books/'.$world['acmeBook']->getKey().'/rules/'.$rule->getKey();

    // Not the stored subject: nobody. The permission that came with it is not written either.
    ApiWorld::call($this, 'PUT', $path, $token, ['subject_id' => null, 'permission' => AddressBookRule::PERM_FULL])
        ->assertStatus(422)->assertJsonValidationErrors('subject_id');

    expect($rule->fresh()->subject_id)->toBe($id('acmeUser'))
        ->and($rule->fresh()->permission)->toBe(AddressBookRule::PERM_READ)
        ->and(ConsoleAudit::where('action', 'address-book.rule-update')->count())->toBe(0);

    // A rule about everybody says so.
    ApiWorld::call($this, 'PUT', $path, $token, [
        'subject_type' => 'everyone', 'subject_id' => null, 'permission' => AddressBookRule::PERM_FULL,
    ])->assertOk()->assertJsonPath('data.subject_type', 'everyone')->assertJsonPath('data.subject_id', null);
});

it('refuses a DELETE whose body cannot be read, and deletes nothing', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['platform']);
    $device = '/api/v1/devices/'.$world['acmeDevice']->getKey();

    // Malformed, a list, a bare value: none of them is one object, and none of them deletes.
    foreach (['{"remove_from_address_books": ', '[1]', '"yes"'] as $body) {
        ApiWorld::call($this, 'DELETE', $device, $token, $body)->assertStatus(400)
            ->assertExactJson(ApiWorld::error(400, 'The request body must be one JSON object.'));
    }

    // A form under a form's content type is not one either: on a DELETE the body is read or refused.
    // Sent as it would be on the wire, with the body in it (a test's delete() would put the fields in the request instead).
    app('auth')->forgetGuards();

    $this->call('DELETE', $device, [], [], [], [
        'HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token, 'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
    ], 'remove_from_address_books=1')->assertStatus(400);

    // A good JSON body under a content type the framework does not read as fields is refused too:
    // read as empty, it would delete the device without the cleanup it asks for.
    $notJson = ApiWorld::error(400, 'Send the body as JSON, with Content-Type: application/json.');

    foreach (['text/plain', 'application/xml'] as $contentType) {
        app('auth')->forgetGuards();

        $this->call('DELETE', $device, [], [], [], [
            'HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token, 'CONTENT_TYPE' => $contentType,
        ], '{"remove_from_address_books":true}')->assertStatus(400)->assertExactJson($notJson);
    }

    // The same on an update: the fields would be dropped, and the answer would say "updated".
    app('auth')->forgetGuards();

    $this->call('PUT', '/api/v1/customers/'.$world['acmeCustomer']->getKey(), [], [], [], [
        'HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token, 'CONTENT_TYPE' => 'text/plain',
    ], '{"note": "Dropped on the floor"}')->assertStatus(400)->assertExactJson($notJson);

    expect(Customer::findOrFail($world['acmeCustomer']->getKey())->note)->toBeNull();

    // A body that names no row is refused before the route asks for it.
    ApiWorld::call($this, 'DELETE', '/api/v1/user-groups/'.$world['acmeUserGroup']->getKey().'/members', $token, '{"user_id": ')
        ->assertStatus(400);

    expect(Device::withTrashed()->whereKey($world['acmeDevice']->getKey())->exists())->toBeTrue()
        ->and(Device::withTrashed()->whereKey($world['acmeDevice']->getKey())->value('deleted_at'))->toBeNull();

    // No body is no request for a cleanup, and one object is read.
    ApiWorld::call($this, 'DELETE', '/api/v1/user-groups/'.$world['acmeUserGroup']->getKey().'/members', $token, [])
        ->assertStatus(422)->assertJsonValidationErrors('user_id');
    ApiWorld::call($this, 'DELETE', $device, $token, ['remove_from_address_books' => true])->assertOk();

    expect(Device::withTrashed()->whereKey($world['acmeDevice']->getKey())->exists())->toBeFalse();
});

it('leaves an address-book rule as it was when the subject it is moved to is refused', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);
    $id = fn (string $key): int => (int) $world[$key]->getKey();

    $rule = AddressBookRule::forceCreate([
        'address_book_id' => $world['acmeBook']->getKey(), 'subject_type' => 'user',
        'subject_id' => $id('acmeUser'), 'permission' => AddressBookRule::PERM_READ,
    ]);
    $path = '/api/v1/address-books/'.$world['acmeBook']->getKey().'/rules/'.$rule->getKey();

    // Another organization's account, together with a change that would be fine on its own.
    ApiWorld::call($this, 'PUT', $path, $token, ['subject_id' => $id('globexAdmin'), 'permission' => AddressBookRule::PERM_FULL])
        ->assertStatus(422)->assertJsonValidationErrors('subject_id');

    // Nothing of it was written, and the audit record has no update.
    $rule = $rule->fresh();

    expect($rule->subject_id)->toBe($id('acmeUser'))
        ->and($rule->permission)->toBe(AddressBookRule::PERM_READ)
        ->and(ConsoleAudit::where('action', 'address-book.rule-update')->count())->toBe(0);

    // The same change with a subject of this organization is written, and on record.
    ApiWorld::call($this, 'PUT', $path, $token, ['subject_id' => $id('acmeAdmin'), 'permission' => AddressBookRule::PERM_FULL])
        ->assertOk()->assertJsonPath('data.subject_id', $id('acmeAdmin'))->assertJsonPath('data.permission', AddressBookRule::PERM_FULL);

    expect(ConsoleAudit::where('action', 'address-book.rule-update')->count())->toBe(1);
});

it('refuses a rule about a user or a group that names no subject, or one of another organization', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);
    $id = fn (string $key): int => (int) $world[$key]->getKey();
    $path = '/api/v1/address-books/'.$world['acmeBook']->getKey().'/rules';

    foreach ([
        ['subject_type' => 'user', 'permission' => AddressBookRule::PERM_READ],
        ['subject_type' => 'user', 'subject_id' => null, 'permission' => AddressBookRule::PERM_READ],
        ['subject_type' => 'group', 'permission' => AddressBookRule::PERM_READ],
        ['subject_type' => 'user', 'subject_id' => $id('globexAdmin'), 'permission' => AddressBookRule::PERM_READ],
    ] as $body) {
        ApiWorld::call($this, 'POST', $path, $token, $body)->assertStatus(422)->assertJsonValidationErrors('subject_id');
    }

    // None of them was written: the book keeps the one rule the world gave it.
    expect($world['acmeBook']->rules()->count())->toBe(1)
        ->and(ConsoleAudit::where('action', 'address-book.rule-add')->count())->toBe(0);

    // A rule about everyone names nobody; one about a group of this organization names it.
    ApiWorld::call($this, 'POST', $path, $token, ['subject_type' => 'everyone', 'permission' => AddressBookRule::PERM_READ])
        ->assertCreated()->assertJsonPath('data.subject_id', null);
    ApiWorld::call($this, 'POST', $path, $token, [
        'subject_type' => 'group', 'subject_id' => $id('acmeUserGroup'), 'permission' => AddressBookRule::PERM_READ_WRITE,
    ])->assertCreated()->assertJsonPath('data.subject_id', $id('acmeUserGroup'));
});

it('refuses a rule moved to a user or a group without a subject, and clears the subject of one moved to everyone', function () {
    $world = ApiWorld::world();
    $token = ApiWorld::token($world['acmeAdmin']);
    $id = fn (string $key): int => (int) $world[$key]->getKey();
    $path = fn (AddressBookRule $rule): string => '/api/v1/address-books/'.$world['acmeBook']->getKey().'/rules/'.$rule->getKey();

    // The rule of the world is about everyone: making it about a user needs the user.
    $everyone = $world['acmeRule'];

    ApiWorld::call($this, 'PUT', $path($everyone), $token, ['subject_type' => 'user', 'permission' => AddressBookRule::PERM_FULL])
        ->assertStatus(422)->assertJsonValidationErrors('subject_id');

    expect($everyone->fresh()->subject_type)->toBe('everyone')
        ->and($everyone->fresh()->permission)->toBe(AddressBookRule::PERM_READ);

    // A rule about a group, moved to everyone: it has no subject any more.
    $rule = AddressBookRule::forceCreate([
        'address_book_id' => $world['acmeBook']->getKey(), 'subject_type' => 'group',
        'subject_id' => $id('acmeUserGroup'), 'permission' => AddressBookRule::PERM_READ,
    ]);

    ApiWorld::call($this, 'PUT', $path($rule), $token, ['subject_type' => 'everyone', 'subject_id' => $id('acmeUser')])->assertOk()
        ->assertJsonPath('data.subject_type', 'everyone')->assertJsonPath('data.subject_id', null);

    expect($rule->fresh()->subject_id)->toBeNull();

    // Only the permission: the subject stays.
    ApiWorld::call($this, 'PUT', $path($rule), $token, ['permission' => AddressBookRule::PERM_FULL])->assertOk()
        ->assertJsonPath('data.subject_type', 'everyone')->assertJsonPath('data.permission', AddressBookRule::PERM_FULL);
});
