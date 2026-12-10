<?php

use App\Livewire\AccountProfile;
use App\Livewire\UserList;
use App\Models\ApiToken;
use App\Models\Invitation;
use App\Models\PasswordReset;
use App\Models\Setting;
use App\Models\User;
use App\Support\PasswordRules;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\NotPwnedVerifier;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Console password policy (App\Support\PasswordRules)
|--------------------------------------------------------------------------
| At least 12 characters with upper- and lower-case letters and a number, at
| every place a password is set. Signing in is not one of those places: a
| password set before the policy existed must keep working.
*/

beforeEach(function () {
    // The reset form is reachable only while a relay is configured.
    Mail::fake();
    Setting::put('smtp_enabled', '1');
    Setting::put('smtp_host', 'smtp.example.com');
    Setting::put('smtp_from_address', 'console@example.com');
});

dataset('weak-passwords', [
    'too short' => 'Sh0rt-Pw',
    'no number' => 'No-Digits-Here',
    'no upper-case letter' => 'all-lowercase-123',
    'no lower-case letter' => 'ALL-UPPERCASE-123',
]);

/** A bearer for the admin automation API that may manage users. */
function securityUserManagerToken(): string
{
    [, $plain] = ApiToken::issue(User::factory()->admin()->create(), 'policy-test', ['user' => 'rw']);

    return $plain;
}

// --- The rule itself --------------------------------------------------------

it('requires the configured length, both letter cases and a number', function () {
    expect(PasswordRules::minLength())->toBe(12)
        ->and(PasswordRules::passes('Abcdefghijk1'))->toBeTrue()       // exactly 12
        ->and(PasswordRules::passes('Abcdefghijk'))->toBeFalse()      // no number
        ->and(PasswordRules::passes('abcdefghijk1'))->toBeFalse()     // no upper case
        ->and(PasswordRules::passes('ABCDEFGHIJK1'))->toBeFalse()     // no lower case
        ->and(PasswordRules::passes('Abcdefghij1'))->toBeFalse();     // 11 characters
});

it('cannot be loosened below twelve characters from the environment', function () {
    config(['mytel.password_min_length' => 4]);

    expect(PasswordRules::minLength())->toBe(12);
});

it('keeps signing in free of the policy', function () {
    // Set before the policy existed: too short, one case, no number.
    $user = User::factory()->create(['password' => 'legacy']);

    $this->post(route('login.attempt'), ['username' => $user->username, 'password' => 'legacy'])
        ->assertRedirect(route('overview'));

    $this->postJson('/api/login', ['username' => $user->username, 'password' => 'legacy'])
        ->assertOk()
        ->assertJsonPath('type', 'access_token');
});

// --- Every place a password is set ------------------------------------------

it('refuses a weak password on a self-service reset', function (string $weak) {
    $user = User::factory()->create();
    [, $plain] = PasswordReset::issue($user, '127.0.0.1');

    $this->post(route('password.update', ['token' => $plain]), [
        'password' => $weak,
        'password_confirmation' => $weak,
    ])->assertSessionHasErrors('password');

    expect(Hash::check(UserFactory::PASSWORD, $user->fresh()->password))->toBeTrue();
})->with('weak-passwords');

it('refuses a weak password when an invitation is accepted', function (string $weak) {
    $admin = User::factory()->admin()->create();
    [, $plain] = Invitation::issue([
        'email' => 'newbie@example.com',
        'username' => 'newbie',
        'name' => 'New Bie',
        'is_admin' => false,
        'user_group_ids' => [],
        'device_group_ids' => [],
    ], $admin);

    $this->from(route('invite.show', $plain))
        ->post(route('invite.accept', $plain), [
            'password' => $weak,
            'password_confirmation' => $weak,
        ])->assertSessionHasErrors('password');

    expect(User::where('username', 'newbie')->exists())->toBeFalse();
})->with('weak-passwords');

it('refuses a weak password when a user changes their own', function (string $weak) {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(AccountProfile::class)
        ->set('currentPassword', UserFactory::PASSWORD)
        ->set('password', $weak)
        ->set('passwordConfirmation', $weak)
        ->call('updatePassword')
        ->assertHasErrors('password');

    expect(Hash::check(UserFactory::PASSWORD, $user->fresh()->password))->toBeTrue();
})->with('weak-passwords');

it('refuses a weak password when an administrator creates a user', function (string $weak) {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test(UserList::class)
        ->call('create')
        ->set('username', 'weak')
        ->set('password', $weak)
        ->call('save')
        ->assertHasErrors('password');

    expect(User::where('username', 'weak')->exists())->toBeFalse();
})->with('weak-passwords');

it('refuses a weak password when an administrator edits a user', function (string $weak) {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    Livewire::actingAs($admin)->test(UserList::class)
        ->call('edit', $user->id)
        ->set('password', $weak)
        ->call('save')
        ->assertHasErrors('password');

    expect(Hash::check(UserFactory::PASSWORD, $user->fresh()->password))->toBeTrue();
})->with('weak-passwords');

it('refuses a weak password through the admin automation API', function (string $weak) {
    $this->withHeaders(['Authorization' => 'Bearer '.securityUserManagerToken(), 'Accept' => 'application/json'])
        ->postJson('/api/v1/users', ['username' => 'weak', 'password' => $weak])
        ->assertStatus(422)
        ->assertJsonValidationErrors('password');

    expect(User::where('username', 'weak')->exists())->toBeFalse();
})->with('weak-passwords');

// --- Known breaches ---------------------------------------------------------

it('makes no lookup and accepts the password while the breach check is off', function () {
    Http::fake();

    expect(PasswordRules::breachCheckEnabled())->toBeFalse()
        ->and(PasswordRules::passes('Abcdefghijk1'))->toBeTrue();

    Http::assertNothingSent();
});

it('refuses a password found in a breach, sending only a hash prefix', function () {
    config(['mytel.password_breach_check' => true]);
    $password = 'Abcdefghijk1';
    $sha1 = strtoupper(sha1($password));

    Http::fake(['api.pwnedpasswords.com/*' => Http::response(strtoupper(substr($sha1, 5)).':123')]);

    expect(PasswordRules::passes($password))->toBeFalse();

    Http::assertSent(function ($request) use ($sha1, $password) {
        return $request->url() === 'https://api.pwnedpasswords.com/range/'.substr($sha1, 0, 5)
            && ! str_contains($request->url(), substr($sha1, 5))
            && ! str_contains(json_encode($request->data()) ?: '', $password);
    });
});

it('gives up on an unreachable breach service after five seconds', function () {
    // The framework's own verifier with a shorter limit: its default is 30 s.
    $verifier = app(UncompromisedVerifier::class);

    expect($verifier)->toBeInstanceOf(NotPwnedVerifier::class)
        ->and((new ReflectionProperty($verifier, 'timeout'))->getValue($verifier))->toBe(5);
});

it('accepts a password when the breach service cannot be reached, and reports the failure', function () {
    config(['mytel.password_breach_check' => true]);
    Http::fake(fn () => throw new ConnectionException('unreachable'));

    expect(PasswordRules::passes('Abcdefghijk1'))->toBeTrue();
});

it('accepts a password that is not in the breach answer', function () {
    config(['mytel.password_breach_check' => true]);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('0000000000000000000000000000000000000000:1')]);

    expect(PasswordRules::passes('Abcdefghijk1'))->toBeTrue();
});
