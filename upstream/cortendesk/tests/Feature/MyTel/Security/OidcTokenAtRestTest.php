<?php

use App\Models\ClientToken;
use App\Models\OidcAuthRequest;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| The client token of a single sign-on is encrypted at rest
|--------------------------------------------------------------------------
| The browser half of the RustDesk client's single sign-on issues a client
| token and leaves it on oidc_auth_requests until the client polls for it,
| within five minutes. Until DEF-012 that row held the token in clear: the
| one place a client credential sat on disk unhashed. Nothing deletes a
| request whose client never came back for it, so such a token stayed.
*/

const SSO_DEVICE = ['id' => '123456789', 'uuid' => 'bWFjaGluZQ==', 'os' => 'windows', 'type' => 'client'];

/** Leave a client token on a pending request, as the browser callback does. */
function ssoAuthorizedRequest(User $user): array
{
    $pending = OidcAuthRequest::start(SSO_DEVICE);
    $issued = ClientToken::issue($user, SSO_DEVICE);

    $pending->forceFill([
        'user_id' => $user->id,
        'access_token' => $issued->plainText(),
        'authorized_at' => now(),
    ])->save();

    return [$pending, $issued->plainText()];
}

/** The poll of the device that started the flow. */
function ssoPoll(OidcAuthRequest $pending): TestResponse
{
    return test()->getJson('/api/oidc/auth-query?'.http_build_query([
        'code' => $pending->code,
        'id' => SSO_DEVICE['id'],
        'uuid' => SSO_DEVICE['uuid'],
    ]));
}

/** Everything logged from here on, message and context, one line per record. */
function ssoCaptureLog(): ArrayObject
{
    $lines = new ArrayObject;
    Event::listen(MessageLogged::class, function (MessageLogged $record) use ($lines) {
        $lines->append($record->message.' '.json_encode($record->context));
    });

    return $lines;
}

function ssoLogText(ArrayObject $lines): string
{
    return implode("\n", $lines->getArrayCopy());
}

it('stores the client token encrypted, never in clear', function () {
    [$pending, $plain] = ssoAuthorizedRequest(User::factory()->create());

    $row = DB::table('oidc_auth_requests')->where('code', $pending->code)->first();
    $stored = (string) $row->access_token;

    expect($stored)->not->toBe('')->not->toBe($plain)
        ->and(Crypt::decryptString($stored))->toBe($plain)
        ->and(json_encode($row))->not->toContain($plain)
        // The model reads what it wrote.
        ->and(OidcAuthRequest::query()->whereKey($pending->id)->first()?->access_token)->toBe($plain);
});

it('hands the stored token to the client once, and the token works', function () {
    [$pending, $plain] = ssoAuthorizedRequest(User::factory()->create());

    ssoPoll($pending)
        ->assertOk()
        ->assertJsonPath('type', 'access_token')
        ->assertJsonPath('access_token', $plain);

    expect(OidcAuthRequest::query()->whereKey($pending->id)->exists())->toBeFalse();

    // The code cannot be redeemed twice.
    ssoPoll($pending)->assertExactJson(['error' => 'No authed oidc is found']);

    $this->withToken($plain)->postJson('/api/currentUser', [])->assertOk();
});

it('keeps the token out of every serialized form of the request', function () {
    [$pending, $plain] = ssoAuthorizedRequest(User::factory()->create());

    expect(json_encode($pending->toArray()))->not->toContain($plain)
        ->and($pending->toArray())->not->toHaveKey('access_token')
        ->and(json_encode($pending->jsonSerialize()))->not->toContain($plain)
        ->and(json_encode($pending->getAttributes()))->not->toContain($plain)
        // Still there for the hand-over.
        ->and($pending->access_token)->toBe($plain);
});

it('never writes the token to the log', function () {
    $lines = ssoCaptureLog();

    [$pending, $plain] = ssoAuthorizedRequest(User::factory()->create());
    ssoPoll($pending)->assertJsonPath('access_token', $plain);

    expect(ssoLogText($lines))->not->toContain($plain);
});

it('refuses a token that was stored in clear before, and tells the client to start again', function () {
    $lines = ssoCaptureLog();

    [$pending, $plain] = ssoAuthorizedRequest(User::factory()->create());

    // The row as the previous release wrote it.
    DB::table('oidc_auth_requests')->where('id', $pending->id)->update(['access_token' => $plain]);
    $legacy = OidcAuthRequest::query()->whereKey($pending->id)->first();

    // Reading it is the failure; whether it is authorized is not.
    expect($legacy->isAuthorized())->toBeTrue()
        ->and(fn () => $legacy->access_token)->toThrow(DecryptException::class);

    ssoPoll($pending)
        ->assertOk()
        ->assertExactJson(['error' => __('messages.oidc_request_expired')]);

    // Not handed out, not kept to be polled again, and not named in the log
    // (which does record why the request was dropped).
    expect(OidcAuthRequest::query()->whereKey($pending->id)->exists())->toBeFalse()
        ->and(ssoLogText($lines))->not->toContain($plain)
        ->toContain('OIDC: client token unreadable');
});

it('refuses the same way a token stored under another app key', function () {
    [$pending, $plain] = ssoAuthorizedRequest(User::factory()->create());

    $elsewhere = (new Encrypter(random_bytes(32), 'AES-256-CBC'))->encryptString($plain);
    DB::table('oidc_auth_requests')->where('id', $pending->id)->update(['access_token' => $elsewhere]);

    ssoPoll($pending)
        ->assertOk()
        ->assertExactJson(['error' => __('messages.oidc_request_expired')])
        ->assertJsonMissingPath('access_token');

    expect(OidcAuthRequest::query()->whereKey($pending->id)->exists())->toBeFalse();
});

it('keeps answering a request that is not authorized yet with the pending sentinel', function () {
    $pending = OidcAuthRequest::start(SSO_DEVICE);

    ssoPoll($pending)->assertExactJson(['error' => 'No authed oidc is found']);

    expect(OidcAuthRequest::query()->whereKey($pending->id)->exists())->toBeTrue();
});

it('upgrades the database of the previous release: the column widens and clear tokens are encrypted in place', function () {
    $migration = require database_path('migrations/2026_12_11_000090_encrypt_oidc_auth_request_tokens.php');
    $columnType = fn () => collect(Schema::getColumns('oidc_auth_requests'))->firstWhere('name', 'access_token')['type'] ?? null;
    $stored = fn (int $id) => (string) DB::table('oidc_auth_requests')->where('id', $id)->value('access_token');

    // Back to the schema of the previous release. A schema change commits the
    // test's transaction on MySQL, so this test deletes what it writes itself.
    $migration->down();
    $user = null;

    try {
        $user = User::factory()->create();
        $issued = ClientToken::issue($user, SSO_DEVICE);
        $pending = OidcAuthRequest::start(SSO_DEVICE);

        // The authorized row as the previous release left it.
        DB::table('oidc_auth_requests')->where('id', $pending->id)->update([
            'user_id' => $user->id,
            'access_token' => $issued->plainText(),
            'authorized_at' => now(),
        ]);
        expect($columnType())->not->toBe('text')
            ->and($stored($pending->id))->toBe($issued->plainText());

        $migration->up();

        expect($columnType())->toBe('text')
            ->and($stored($pending->id))->not->toBe($issued->plainText())
            ->and(Crypt::decryptString($stored($pending->id)))->toBe($issued->plainText());

        // Running it again changes nothing, and the sign-in in flight completes.
        $once = $stored($pending->id);
        $migration->up();

        expect($stored($pending->id))->toBe($once);

        ssoPoll($pending)->assertJsonPath('access_token', $issued->plainText());
    } finally {
        DB::table('client_tokens')->where('user_id', $user?->id ?? 0)->delete();
        DB::table('oidc_auth_requests')->delete();
        DB::table('users')->where('id', $user?->id ?? 0)->delete();

        // The schema the tests after this one were migrated to.
        $migration->up();
    }

    expect($columnType())->toBe('text');
});
