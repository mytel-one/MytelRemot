<?php

/*
|--------------------------------------------------------------------------
| API-003 — an administrator's own tokens through the API
|--------------------------------------------------------------------------
|
| The plaintext is in the answer of create, once: only its sha256 is stored,
| no list or audit record carries it. A token minted here never holds more
| than the token that asked. Revocation keeps the row, with the time.
*/

use App\Models\ApiToken;
use App\Models\ConsoleAudit;
use App\Models\User;
use Tests\Feature\MyTel\Api\ApiWorld;

/** The permission matrix of a row, its levels as strings. @return array<string, string> */
function apiLevels(int $id): array
{
    return array_map(fn ($level) => (string) $level, ApiToken::findOrFail($id)->permissions);
}

it("lists the caller's tokens only, and never a hash or a plaintext", function () {
    $platform = User::factory()->admin()->create();
    [, $plain] = ApiToken::issue($platform, 'inventory', ['device' => 'r']);
    [, $theirs] = ApiToken::issue(User::factory()->admin()->create(), 'theirs', ['device' => 'r']);
    $caller = ApiWorld::issue($platform, ['token' => 'r']);

    $page = ApiWorld::call($this, 'GET', '/api/v1/tokens', $caller[1])->assertOk();

    expect($page->json('total'))->toBe(2)
        ->and(collect($page->json('data'))->pluck('name')->sort()->values()->all())->toBe(['inventory', $caller[0]->name]);

    expect($page->getContent())->not->toContain($plain)->not->toContain($theirs)
        ->not->toContain('token_hash')->not->toContain(hash('sha256', $plain))
        ->and($page->json('data.0'))->toHaveKeys([
            'id', 'name', 'token_prefix', 'permissions', 'address_book_add', 'status',
            'created_at', 'last_used_at', 'expires_at', 'revoked_at',
        ]);
});

it('creates a token, shows it once, stores only its hash, and it works', function () {
    $platform = User::factory()->admin()->create();
    // What the caller holds, a token it issues can be given: `audit` is asked for below.
    $caller = ApiWorld::issue($platform, ['token' => 'rw', 'device' => 'rw', 'audit' => 'rw'])[1];

    $response = ApiWorld::call($this, 'POST', '/api/v1/tokens', $caller, [
        'name' => 'Nightly export', 'permissions' => ['device' => 'r', 'audit' => 'r'], 'expires_in_days' => 30,
    ])->assertCreated()->assertJsonPath('message', 'Token created.');

    $plain = (string) $response->json('data.token');
    $row = ApiToken::findOrFail($response->json('data.id'));

    expect($plain)->toStartWith('cdk_')->toHaveLength(44)
        ->and($row->token_hash)->toBe(hash('sha256', $plain))
        ->and($row->token_prefix)->toBe(substr($plain, 0, 12))
        ->and($row->user_id)->toBe($platform->getKey())
        ->and($row->status())->toBe('active')
        ->and($row->expires_at)->not->toBeNull()
        ->and((int) round(now()->floatDiffInDays($row->expires_at)))->toBe(30);

    $levels = apiLevels($row->getKey());

    expect($response->json('data.permissions.device'))->toBe('r', $response->content())
        ->and($levels['device'])->toBe('r', $response->content())->and($levels['audit'])->toBe('r')
        ->and($levels['user'])->toBe('none')->and($levels['token'])->toBe('none')
        ->and(array_keys($levels))->toEqualCanonicalizing(ApiToken::RESOURCES);

    // The plaintext is nowhere but that one answer.
    expect(json_encode($row->attributesToArray()))->not->toContain($plain)
        ->and(ConsoleAudit::where('summary', 'like', '%'.$plain.'%')->exists())->toBeFalse()
        ->and(ConsoleAudit::where('action', 'api-token.create')->count())->toBe(1);

    $list = ApiWorld::call($this, 'GET', '/api/v1/tokens', $caller)->assertOk();

    expect($list->getContent())->not->toContain($plain)->and($list->json('data.0.name'))->toBe('Nightly export');

    // It works, within what it was given.
    ApiWorld::call($this, 'GET', '/api/v1/devices', $plain)->assertOk();
    ApiWorld::call($this, 'GET', '/api/v1/users', $plain)->assertForbidden();
});

it('never mints a token above the one that asks', function () {
    $platform = User::factory()->admin()->create();
    $caller = ApiWorld::issue($platform, ['token' => 'rw', 'device' => 'r'])[1];

    $response = ApiWorld::call($this, 'POST', '/api/v1/tokens', $caller, [
        'name' => 'Not more', 'permissions' => ['device' => 'rw', 'user' => 'rw', 'token' => 'rw'],
    ])->assertCreated();

    expect($response->json('data.permissions.device'))->toBe('r')
        ->and($response->json('data.permissions.user'))->toBe('none')
        ->and($response->json('data.permissions.token'))->toBe('rw');
});

it('never hands on an address-book grant the token that asks does not hold', function () {
    $world = ApiWorld::world();
    $acmeBook = (int) $world['acmeBook']->getKey();
    $globexBook = (int) $world['globexBook']->getKey();

    // The owner may manage every address book. The token may not change them,
    // and may add entries to Acme's book only.
    $caller = ApiToken::issue($world['platform'], 'caller', ['token' => 'rw'], null, [$acmeBook])[1];

    $minted = ApiWorld::call($this, 'POST', '/api/v1/tokens', $caller, [
        'name' => 'Field agent', 'permissions' => ['address_book' => 'rw'], 'address_book_add' => [$acmeBook, $globexBook],
    ])->assertCreated();

    // The level asked for is brought down to the caller's, and the grant for Globex's book is dropped.
    expect($minted->json('data.permissions.address_book'))->toBe('none')
        ->and($minted->json('data.address_book_add'))->toBe([$acmeBook]);

    // What the token got is what it can do: Acme's book yes, Globex's no.
    $plain = $minted->json('data.token');

    $added = ApiWorld::call($this, 'POST', '/api/v1/address-books/'.$acmeBook.'/peers', $plain, ['rustdesk_id' => '710000009'])->assertCreated();

    // An add-only token gets back the id and nothing else; the same id again adds nothing.
    expect(array_keys($added->json('data')))->toBe(['id'])->and($added->json('message'))->toBe('Peer added.');

    ApiWorld::call($this, 'POST', '/api/v1/address-books/'.$acmeBook.'/peers', $plain, ['rustdesk_id' => '710000009'])
        ->assertStatus(409)->assertExactJson(ApiWorld::error(409, 'Peer already in this address book.'));
    ApiWorld::call($this, 'POST', '/api/v1/address-books/'.$globexBook.'/peers', $plain, ['rustdesk_id' => '710000009'])->assertForbidden();

    // A token that holds no grant hands on none; asking for nothing else, it
    // asks for a token that could do nothing.
    $bare = ApiToken::issue($world['platform'], 'bare', ['token' => 'rw'])[1];

    ApiWorld::call($this, 'POST', '/api/v1/tokens', $bare, ['name' => 'Nothing to give', 'address_book_add' => [$acmeBook]])
        ->assertStatus(422)->assertJsonValidationErrors('permissions');

    // A token that may change address books gives the grant for any book its owner manages.
    $writer = ApiToken::issue($world['platform'], 'writer', ['token' => 'rw', 'address_book' => 'rw'])[1];

    ApiWorld::call($this, 'POST', '/api/v1/tokens', $writer, ['name' => 'Both', 'address_book_add' => [$acmeBook, $globexBook]])
        ->assertCreated()->assertJsonPath('data.address_book_add', [$acmeBook, $globexBook]);

    // The owner's spare token and the three of this test, and the two the API made: nothing more.
    expect(ApiToken::count())->toBe(6);
});

it("revokes one of the caller's tokens: refused from then on, and on record", function () {
    $platform = User::factory()->admin()->create();
    $caller = ApiWorld::issue($platform, ['token' => 'rw'])[1];
    [$row, $plain] = ApiWorld::issue($platform, ['user' => 'r']);

    ApiWorld::call($this, 'GET', '/api/v1/users', $plain)->assertOk();

    $first = ApiWorld::call($this, 'DELETE', '/api/v1/tokens/'.$row->getKey(), $caller)->assertOk();

    expect($first->json('data.status'))->toBe('revoked')->and($first->json('data.revoked_at'))->not->toBeNull()
        ->and($first->json('message'))->toBe('Token revoked.');

    $fresh = $row->fresh();

    expect($fresh)->not->toBeNull()->and($fresh->revoked_at)->not->toBeNull()
        ->and($fresh->is_active)->toBeFalse()->and($fresh->status())->toBe('revoked');

    ApiWorld::call($this, 'GET', '/api/v1/users', $plain)->assertUnauthorized();

    // Again: the first time stays on record, and it is still an answer.
    $again = ApiWorld::call($this, 'DELETE', '/api/v1/tokens/'.$row->getKey(), $caller)->assertOk();

    expect($again->json('data.revoked_at'))->toBe($first->json('data.revoked_at'))
        ->and(ConsoleAudit::where('action', 'api-token.revoke')->count())->toBe(2);
});

it("does not let a token find or revoke another account's", function () {
    $other = User::factory()->admin()->create();
    [, $theirs] = ApiWorld::issue($other, ['user' => 'r']);
    $caller = ApiWorld::issue(User::factory()->admin()->create(), ['token' => 'rw'])[1];

    foreach (['/api/v1/tokens/'.ApiToken::where('user_id', $other->getKey())->value('id'), '/api/v1/tokens/999999'] as $path) {
        ApiWorld::call($this, 'DELETE', $path, $caller)->assertNotFound()->assertJsonPath('code', 404);
    }

    ApiWorld::call($this, 'GET', '/api/v1/users', $theirs)->assertOk();
});

it('revokes the token the request itself is signed with', function () {
    [$row, $plain] = ApiWorld::issue(User::factory()->admin()->create(), ['token' => 'rw']);

    ApiWorld::call($this, 'DELETE', '/api/v1/tokens/'.$row->getKey(), $plain)->assertOk();
    ApiWorld::call($this, 'GET', '/api/v1/tokens', $plain)->assertUnauthorized();
});

it('refuses a token that could do nothing, an unknown resource, and a lifetime out of range', function () {
    $caller = ApiWorld::issue(User::factory()->admin()->create(), ['token' => 'rw'])[1];

    foreach ([
        [['name' => 'Nothing'], 'permissions'],
        [['name' => 'Nothing', 'permissions' => array_fill_keys(ApiToken::RESOURCES, 'none')], 'permissions'],
        [['name' => 'Odd', 'permissions' => ['space_station' => 'rw']], 'permissions'],
        [['name' => 'Odd', 'permissions' => ['device' => 'owner']], 'permissions.device'],
        [['name' => 'Odd', 'expires_in_days' => 0], 'expires_in_days'],
        [['name' => 'Odd', 'expires_in_days' => 3651], 'expires_in_days'],
        [['permissions' => ['device' => 'r']], 'name'],
    ] as [$body, $field]) {
        ApiWorld::call($this, 'POST', '/api/v1/tokens', $caller, $body)->assertStatus(422)->assertJsonValidationErrors($field);
    }

    expect(ApiToken::count())->toBe(1);
});

it('keeps every token issued before revoked_at existed as valid as it was', function () {
    // A row as a release before the migration wrote it: no revoked_at, active, never expiring.
    $legacy = ApiToken::create([
        'name' => 'legacy', 'token_hash' => hash('sha256', 'cdk_legacy'), 'token_prefix' => 'cdk_legacy',
        'user_id' => User::factory()->admin()->create()->getKey(),
        'permissions' => ['device' => 'r', 'user' => 'r'], 'is_active' => true,
    ]);

    expect($legacy->fresh()->revoked_at)->toBeNull()->and($legacy->fresh()->isValid())->toBeTrue()
        ->and($legacy->fresh()->status())->toBe('active')
        ->and(ApiToken::findValid('cdk_legacy'))->not->toBeNull();

    // What those releases wrote for "revoked" is still a revoked token.
    $legacy->update(['is_active' => false]);

    expect($legacy->fresh()->isRevoked())->toBeTrue()->and(ApiToken::findValid('cdk_legacy'))->toBeNull();
});
