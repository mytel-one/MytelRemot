<?php

use App\Models\AlarmLog;
use App\Models\ClientToken;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| Brute-force protection on POST /api/login
|--------------------------------------------------------------------------
| The RustDesk client's sign-in gets the console form's two limiters: five
| failures per account and address, twenty per address across all accounts,
| counted on the form's own keys, so the two channels share one budget and
| raise the same alarms.
*/

/** One sign-in attempt against the client API. */
function clientLogin(string $username, string $password): TestResponse
{
    return test()->postJson('/api/login', [
        'username' => $username,
        'password' => $password,
        'id' => '123456789',
        'uuid' => 'bWFjaGluZQ==',
    ]);
}

/** One sign-in attempt against the console form. */
function webLogin(string $username, string $password): TestResponse
{
    return test()->post(route('login.attempt'), ['username' => $username, 'password' => $password]);
}

function alarmsRaised(): array
{
    return AlarmLog::query()->orderBy('id')->get()->map(fn ($alarm) => [$alarm->typ, json_decode((string) $alarm->info, true)])->all();
}

it('blocks a sixth failed attempt against one account', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        clientLogin($user->username, 'wrong-password-1')->assertOk()->assertJsonPath('error', 'Wrong credentials');
    }

    $refused = clientLogin($user->username, 'wrong-password-1')->assertOk()->json('error');

    expect($refused)->toStartWith('Too many attempts')
        ->and(ClientToken::query()->count())->toBe(0);
});

it('refuses the right password while the account is throttled', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        clientLogin($user->username, 'wrong-password-1');
    }

    clientLogin($user->username, UserFactory::PASSWORD)
        ->assertOk()
        ->assertJsonPath('error', fn (string $error) => str_starts_with($error, 'Too many attempts'));

    expect(ClientToken::query()->count())->toBe(0);
});

it('lets the account try again once the window has passed', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 6; $i++) {
        clientLogin($user->username, 'wrong-password-1');
    }

    $this->travel(61)->seconds();

    clientLogin($user->username, UserFactory::PASSWORD)
        ->assertOk()
        ->assertJsonPath('type', 'access_token');
});

it('counts failures only', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        clientLogin($user->username, UserFactory::PASSWORD)->assertOk()->assertJsonPath('type', 'access_token');
    }

    // Ten successes spent none of the account's five failures: the threshold
    // is still the sixth.
    for ($i = 0; $i < 5; $i++) {
        clientLogin($user->username, 'wrong-password-1')->assertJsonPath('error', 'Wrong credentials');
    }

    clientLogin($user->username, 'wrong-password-1')
        ->assertOk()
        ->assertJsonPath('error', fn (string $error) => str_starts_with($error, 'Too many attempts'));
});

it('clears the account counter after a successful sign-in', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 4; $i++) {
        clientLogin($user->username, 'wrong-password-1');
    }

    clientLogin($user->username, UserFactory::PASSWORD)->assertJsonPath('type', 'access_token');

    // The five failures are whole again: the sixth is the first one refused.
    for ($i = 0; $i < 5; $i++) {
        clientLogin($user->username, 'wrong-password-1')->assertJsonPath('error', 'Wrong credentials');
    }

    clientLogin($user->username, 'wrong-password-1')
        ->assertOk()
        ->assertJsonPath('error', fn (string $error) => str_starts_with($error, 'Too many attempts'));
});

it('does not cap successful sign-ins at the failure budget', function () {
    // A fleet behind one address signing in again is not an attack: only the
    // request-rate ceiling of the route (well above twenty a minute) applies.
    $user = User::factory()->create();

    for ($i = 0; $i < 30; $i++) {
        clientLogin($user->username, UserFactory::PASSWORD)->assertJsonPath('type', 'access_token');
    }
});

it('stops password spraying across many accounts from one address', function () {
    User::factory()->count(25)->create();

    // Four wrong passwords against each of five accounts: no account trips.
    $users = User::query()->orderBy('id')->limit(5)->pluck('username');
    foreach ($users as $username) {
        for ($i = 0; $i < 4; $i++) {
            clientLogin($username, 'wrong-password-1')->assertJsonPath('error', 'Wrong credentials');
        }
    }

    // The twenty-first failure from this address is refused whatever the account.
    clientLogin((string) User::query()->orderBy('id')->skip(5)->value('username'), 'wrong-password-1')
        ->assertOk();

    clientLogin((string) User::query()->orderBy('id')->skip(6)->value('username'), 'wrong-password-1')
        ->assertOk()
        ->assertJsonPath('error', fn (string $error) => str_starts_with($error, 'Too many attempts'));
});

it('raises no alarm for an ordinary failed sign-in', function () {
    User::factory()->create();

    clientLogin('nobody', 'wrong-password-1');

    expect(AlarmLog::query()->count())->toBe(0);
});

it('raises the same brute-force alarm record as the console form', function () {
    User::factory()->create(['username' => 'on-the-form']);
    User::factory()->create(['username' => 'through-the-api']);

    for ($i = 0; $i < 6; $i++) {
        webLogin('on-the-form', 'wrong-password-1');
        clientLogin('through-the-api', 'wrong-password-1');
    }

    expect(alarmsRaised())->toBe([
        [AlarmLog::TYP_BRUTE_FORCE, ['ip' => '127.0.0.1', 'username' => 'on-the-form', 'attempts' => 5, 'window' => '60s']],
        [AlarmLog::TYP_BRUTE_FORCE, ['ip' => '127.0.0.1', 'username' => 'through-the-api', 'attempts' => 5, 'window' => '60s']],
    ]);
});

it('raises the same spraying alarm record as the console form', function () {
    // One wrong password against each of many accounts: no single account trips.
    for ($i = 0; $i < 21; $i++) {
        clientLogin('account-'.$i, 'wrong-password-1');
    }

    expect(alarmsRaised())->toBe([
        [AlarmLog::TYP_SPRAYING, ['ip' => '127.0.0.1', 'attempts' => 20, 'window' => '60s', 'last_username' => 'account-20']],
    ]);
});

it('raises one alarm per attack, not one per request', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 50; $i++) {
        clientLogin($user->username, 'wrong-password-1');
    }

    expect(AlarmLog::query()->count())->toBe(1);
});

it('shares one budget between the form and the client API', function () {
    $user = User::factory()->create();

    // Five failures through the API...
    for ($i = 0; $i < 5; $i++) {
        clientLogin($user->username, 'wrong-password-1');
    }

    // ...and the form refuses the account's next attempt, right password or not.
    webLogin($user->username, UserFactory::PASSWORD)->assertSessionHasErrors('username');
    $this->assertGuest();

    $this->travel(61)->seconds();

    // Five failures through the form...
    for ($i = 0; $i < 5; $i++) {
        webLogin($user->username, 'wrong-password-1');
    }

    // ...and the API refuses the account's next attempt.
    clientLogin($user->username, UserFactory::PASSWORD)
        ->assertOk()
        ->assertJsonPath('error', fn (string $error) => str_starts_with($error, 'Too many attempts'));

    expect(ClientToken::query()->count())->toBe(0);
});
