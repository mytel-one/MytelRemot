<?php

use App\Livewire\UserList;
use App\Models\ApiToken;
use App\Models\PasswordReset;
use App\Models\Setting;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Revoking access ends a session that is open in another browser
|--------------------------------------------------------------------------
| Sessions live in the database (config/session.php: driver "database"), which
| is what lets "force logout" and a password reset end a session someone else
| is holding. These tests run against the database driver explicitly and with
| real session cookies, so they fail if the rows stop being what a browser's
| next request is answered from.
*/

beforeEach(function () {
    config(['session.driver' => 'database']);

    // The reset form is reachable only while a relay is configured.
    Mail::fake();
    Setting::put('smtp_enabled', '1');
    Setting::put('smtp_host', 'smtp.example.com');
    Setting::put('smtp_from_address', 'console@example.com');
});

/**
 * Start every request with a fresh session store and fresh auth guards, the
 * way a real server answers each request on its own: only what the database
 * holds for the cookie presented decides whether its browser is still signed
 * in. Tests reuse one app, which otherwise carries the session store, the
 * default guard and the signed-in user over from the previous request.
 */
function forgetInMemorySession(): void
{
    app()->forgetInstance('session.store');
    app()->forgetInstance('auth.driver');
    app()->forgetInstance(Guard::class);
    app('auth')->forgetGuards();
    app('session')->forgetDrivers();

    // An "auth:api-token" route moves the default guard to its own for good.
    config(['auth.defaults.guard' => 'web']);
}

/** Sign in the way a browser does and return the session cookie it was given. */
function browserSignIn(User $user): string
{
    forgetInMemorySession();

    return test()->post('/login', ['username' => $user->username, 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('overview'))
        ->getCookie(config('session.cookie'))
        ->getValue();
}

/**
 * Send a request from the browser that holds the given session cookie (none
 * when null), and from no other: each browser keeps its own cookies.
 */
function browserRequest(?string $sessionId, string $method, string $uri, array $data = []): TestResponse
{
    forgetInMemorySession();

    $name = config('session.cookie');
    $cookies = $sessionId === null ? [] : [
        $name => encrypt(CookieValuePrefix::create($name, app('encrypter')->getKey()).$sessionId, false),
    ];

    return test()->call($method, $uri, $data, $cookies);
}

/** An administrator's bearer that may manage users. */
function userManagerToken(): string
{
    [, $plain] = ApiToken::issue(User::factory()->admin()->create(), 'force-logout', ['user' => 'rw']);

    return $plain;
}

function liveSessionsOf(User $user): int
{
    return DB::table('sessions')->where('user_id', $user->id)->count();
}

it('ships with sessions in the database', function () {
    expect(file_get_contents(config_path('session.php')))->toContain("env('SESSION_DRIVER', 'database')");
});

it('stores a signed-in browser session in the database', function () {
    $user = User::factory()->create();

    $sessionId = browserSignIn($user);

    expect($sessionId)->toBeString()->not->toBe('')
        ->and(liveSessionsOf($user))->toBe(1)
        ->and(DB::table('sessions')->where('id', $sessionId)->value('user_id'))->toBe($user->id);
});

it('ends a session open in another browser when an administrator forces a logout', function () {
    $victim = User::factory()->create();
    $stolen = browserSignIn($victim);

    // It is a live session: the cookie still opens an authenticated page.
    browserRequest($stolen, 'GET', '/account')->assertOk();

    // The administrator acts from a request of their own.
    forgetInMemorySession();
    $this->withToken(userManagerToken())
        ->postJson("/api/v1/users/{$victim->id}/force-logout")
        ->assertOk();

    expect(liveSessionsOf($victim))->toBe(0);

    browserRequest($stolen, 'GET', '/account')->assertRedirect(route('login'));
});

it('ends a session open in another browser when an administrator disables the account', function () {
    $victim = User::factory()->create();
    $stolen = browserSignIn($victim);

    // The administrator acts from a request of their own.
    forgetInMemorySession();
    $this->withToken(userManagerToken())
        ->postJson("/api/v1/users/{$victim->id}/disable")
        ->assertOk();

    browserRequest($stolen, 'GET', '/account')->assertRedirect(route('login'));
});

it('ends a session open in another browser when the console forces a logout', function () {
    $admin = User::factory()->admin()->create();
    $victim = User::factory()->create();
    $stolen = browserSignIn($victim);

    // The administrator acts from a request of their own: sharing the
    // browser's session store would write the administrator's id on its row.
    forgetInMemorySession();
    Livewire::actingAs($admin)->test(UserList::class)->call('forceLogout', $victim->id);

    expect(liveSessionsOf($victim))->toBe(0);

    browserRequest($stolen, 'GET', '/account')->assertRedirect(route('login'));
});

it('ends a session open in another browser when the password is reset', function () {
    $user = User::factory()->create();
    $stolen = browserSignIn($user);

    // The real user asks for a link and uses it from their own, signed-out browser.
    [, $token] = PasswordReset::issue($user, '203.0.113.9');

    browserRequest(null, 'POST', route('password.update', ['token' => $token]), [
        'password' => UserFactory::FORMER_PASSWORD,
        'password_confirmation' => UserFactory::FORMER_PASSWORD,
    ])->assertRedirect(route('login'));

    expect(liveSessionsOf($user))->toBe(0);

    // The stolen session is gone...
    browserRequest($stolen, 'GET', '/account')->assertRedirect(route('login'));

    // ...and the old password with it: a sign-in attempt opens no session for
    // the account, where the new one opens one.
    browserRequest(null, 'POST', '/login', ['username' => $user->username, 'password' => UserFactory::PASSWORD]);
    expect(liveSessionsOf($user))->toBe(0);

    browserRequest(null, 'POST', '/login', ['username' => $user->username, 'password' => UserFactory::FORMER_PASSWORD]);
    expect(liveSessionsOf($user))->toBe(1);
});

it('leaves the sessions of everyone else alone', function () {
    $victim = User::factory()->create();
    $other = User::factory()->create();
    browserSignIn($victim);
    $otherSession = browserSignIn($other);

    // The administrator acts from a request of their own.
    forgetInMemorySession();
    $this->withToken(userManagerToken())
        ->postJson("/api/v1/users/{$victim->id}/force-logout")
        ->assertOk();

    expect(liveSessionsOf($victim))->toBe(0)
        ->and(liveSessionsOf($other))->toBe(1);

    browserRequest($otherSession, 'GET', '/account')->assertOk();
});
