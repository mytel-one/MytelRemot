<?php

use App\Models\ClientToken;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Client bearer tokens are stored hashed
|--------------------------------------------------------------------------
| POST /api/login hands the client its token once. From then on only the
| sha256 of the token is on disk, so a database read or a backup holds nothing
| a client can present. The API the client sees does not change.
*/

function securityClientLogin(User $user): string
{
    return test()->postJson('/api/login', [
        'username' => $user->username,
        'password' => UserFactory::PASSWORD,
        'id' => '123456789',
        'uuid' => 'bWFjaGluZQ==',
        'deviceInfo' => ['os' => 'windows', 'type' => 'client', 'name' => 'PC'],
    ])->assertOk()->assertJsonPath('type', 'access_token')->json('access_token');
}

it('stores only the hash of the token it hands to the client', function () {
    $user = User::factory()->create();

    $plain = securityClientLogin($user);
    $row = DB::table('client_tokens')->sole();

    expect($plain)->toBeString()
        ->and(strlen($plain))->toBe(48)   // the format clients already know
        ->and($row->token_hash)->toBe(hash('sha256', $plain))
        ->and($row->token)->toBeNull()
        ->and(json_encode($row))->not->toContain($plain);
});

it('still accepts the token it handed out, and nothing else', function () {
    $plain = securityClientLogin(User::factory()->create());

    $this->withToken($plain)->postJson('/api/currentUser', [])->assertOk();

    // Another test request from scratch: neither the first token nor the user
    // it signed in may linger in it. The request guard keeps its user for the
    // life of the app, and tests reuse one app, so the guards are dropped too.
    $this->flushHeaders();
    app('auth')->forgetGuards();
    $this->withToken($plain.'x')->postJson('/api/currentUser', [])->assertUnauthorized();
    $this->flushHeaders();
    app('auth')->forgetGuards();
    // The hash that is stored is not a credential either.
    $this->withToken(hash('sha256', $plain))->postJson('/api/currentUser', [])->assertUnauthorized();
});

it('exposes the plaintext on the issuing model only', function () {
    $user = User::factory()->create();
    $issued = ClientToken::issue($user, ['id' => '123456789']);

    // Readable where it was created...
    expect($issued->plainText())->toBeString()
        ->and($issued->token)->toBe($issued->plainText())
        // ...and absent from everything that could be persisted or serialized.
        ->and($issued->getAttributes())->not->toContain($issued->plainText())
        ->and(json_encode($issued->toArray()))->not->toContain($issued->plainText())
        ->not->toContain('token_hash');

    $loaded = ClientToken::query()->sole();

    expect($loaded->token_hash)->toBe(hash('sha256', $issued->plainText()))
        ->and($loaded->token)->toBeNull()
        ->and($loaded->plainText())->toBeNull()
        ->and(ClientToken::findValid($issued->plainText())?->id)->toBe($loaded->id)
        ->and(ClientToken::findValid('no-such-token'))->toBeNull()
        ->and(ClientToken::findValid(''))->toBeNull();
});

it('hashes a plaintext passed as token instead of storing it', function () {
    $user = User::factory()->create();

    $token = ClientToken::create(['user_id' => $user->id, 'token' => 'tok-123', 'device_id' => '111222333']);
    $token->forceFill(['last_used_at' => now()])->saveQuietly();

    $row = DB::table('client_tokens')->sole();

    expect($row->token_hash)->toBe(hash('sha256', 'tok-123'))
        ->and($row->token)->toBeNull();
});

it('hashes the tokens that were stored in clear before, so those clients stay signed in', function () {
    $user = User::factory()->create();
    $legacy = 'legacy-token-stored-in-clear';

    DB::table('client_tokens')->insert([
        'user_id' => $user->id,
        'token' => $legacy,
        'device_id' => '123456789',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    expect(ClientToken::findValid($legacy))->toBeNull();

    (require database_path('migrations/2026_12_11_000001_hash_client_tokens.php'))->up();

    $row = DB::table('client_tokens')->sole();

    expect($row->token)->toBeNull()
        ->and($row->token_hash)->toBe(hash('sha256', $legacy));

    $this->withToken($legacy)->postJson('/api/currentUser', [])->assertOk();
});
