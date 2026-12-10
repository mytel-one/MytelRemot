<?php

/*
|--------------------------------------------------------------------------
| DEF-009 — every account has an organization, whichever path creates it
|--------------------------------------------------------------------------
|
| The organizations pages place accounts themselves. Every other path — the upstream
| Users screen, an accepted invitation, single sign-on (console and client) and the
| administrator API — names no organization, so the account used to belong to none.
|
| Rule. Exactly one organization installed: every new account lands in it. Otherwise
| the account lands in the organization of the creating or inviting account; an account
| with none to inherit (single sign-on, a platform administrator on the upstream
| screen) lands in the default organization. A full administrator is installation-wide
| and stays outside every organization. The account limit of the organization the
| account lands in applies on every path.
*/

use App\Livewire\UserList;
use App\Models\Device;
use App\Models\Invitation;
use App\Models\OidcAuthRequest;
use App\Models\Setting;
use App\Models\User;
use App\MyTel\Models\Organization;
use App\MyTel\Tenancy\OrganizationRegistry;
use App\MyTel\Tenancy\SystemRoles;
use App\Services\OidcService;
use App\Services\OidcUserResolver;
use Database\Factories\UserFactory;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

const TENANCY_IDP = 'https://idp.tenancy.test/realms/mytel';

/** A throwaway RSA keypair and its JWKS document, once per process. */
function tenancyIdpKeys(): array
{
    static $cached = null;

    if ($cached !== null) {
        return $cached;
    }

    $resource = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

    openssl_pkey_export($resource, $privateKey);
    $details = openssl_pkey_get_details($resource);
    $base64url = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

    return $cached = [
        'private' => $privateKey,
        'jwks' => ['keys' => [[
            'kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => 'tenancy-key',
            'n' => $base64url($details['rsa']['n']), 'e' => $base64url($details['rsa']['e']),
        ]]],
    ];
}

/** Mint a signed ID token with a verified address and a stable identity. */
function tenancyIdToken(array $overrides = []): string
{
    return JWT::encode(array_merge([
        'iss' => TENANCY_IDP,
        'aud' => 'tenancy-console',
        'sub' => 'tenancy-subject-1',
        'exp' => time() + 300,
        'iat' => time(),
        'nonce' => 'tenancy-nonce',
        'email' => 'sso.person@example.com',
        'email_verified' => true,
        'preferred_username' => 'ssoperson',
        'name' => 'Sso Person',
    ], $overrides), tenancyIdpKeys()['private'], 'RS256', 'tenancy-key');
}

/** The claims of that token, for the resolver directly. @return array<string, mixed> */
function tenancyClaims(array $overrides = []): array
{
    return array_merge([
        'iss' => TENANCY_IDP,
        'sub' => 'tenancy-subject-1',
        'email' => 'sso.person@example.com',
        'email_verified' => true,
        'preferred_username' => 'ssoperson',
        'name' => 'Sso Person',
    ], $overrides);
}

/** Single sign-on switched on, new accounts allowed, and a provider that answers. */
function tenancyEnableSso(string $policy = 'active', ?string $idToken = null): void
{
    foreach ([
        'oidc_enabled' => '1',
        'oidc_discovery_url' => TENANCY_IDP,
        'oidc_client_id' => 'tenancy-console',
        'oidc_client_secret' => Crypt::encryptString('tenancy-client-secret-123'),
        'oidc_new_user_policy' => $policy,
    ] as $key => $value) {
        Setting::put($key, $value);
    }

    $metadata = [
        'issuer' => TENANCY_IDP,
        'authorization_endpoint' => TENANCY_IDP.'/protocol/openid-connect/auth',
        'token_endpoint' => TENANCY_IDP.'/protocol/openid-connect/token',
        'jwks_uri' => TENANCY_IDP.'/protocol/openid-connect/certs',
        'userinfo_endpoint' => TENANCY_IDP.'/protocol/openid-connect/userinfo',
        'end_session_endpoint' => TENANCY_IDP.'/protocol/openid-connect/logout',
    ];

    Http::fake([
        TENANCY_IDP.'/.well-known/openid-configuration' => Http::response($metadata),
        TENANCY_IDP.'/protocol/openid-connect/certs' => Http::response(tenancyIdpKeys()['jwks']),
        TENANCY_IDP.'/protocol/openid-connect/token' => Http::response([
            'access_token' => 'access-token-value',
            'id_token' => $idToken ?? tenancyIdToken(),
            'token_type' => 'Bearer',
        ]),
        TENANCY_IDP.'/protocol/openid-connect/userinfo' => Http::response([]),
    ]);
}

/**
 * The default organization with one account and a limit of one: the next account is
 * refused. Returns its id. (A limit of zero means no limit.)
 */
function tenancyFullDefaultOrganization(): int
{
    $default = Organization::where('slug', 'default')->first();

    Tenancy::user($default, SystemRoles::TECHNICIAN);
    $default->update(['limits' => ['max_users' => 1]]);

    return (int) $default->getKey();
}

/** Accept an invitation as a guest, the way a recipient does. */
function tenancyAccept(Invitation $invitation, string $plain): TestResponse
{
    app('auth')->forgetGuards();

    return test()->post('/invite/'.$plain, [
        'password' => UserFactory::PASSWORD,
        'password_confirmation' => UserFactory::PASSWORD,
    ]);
}

/** Issue an invitation in the name of $inviter and return [invitation, plaintext]. @return array{0: Invitation, 1: string} */
function tenancyInvite(User $inviter, string $username, bool $administrator = false): array
{
    return Invitation::issue([
        'email' => $username.'@example.com',
        'username' => $username,
        'is_admin' => $administrator,
    ], $inviter);
}

// --- One organization installed --------------------------------------------------

it('files an account made on the upstream Users screen into the only organization', function () {
    $organizationId = (int) DB::table('organizations')->value('id');

    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(UserList::class)
        ->set('username', 'newcomer')
        ->set('password', UserFactory::PASSWORD)
        ->call('save')
        ->assertHasNoErrors();

    expect(User::withoutGlobalScopes()->where('username', 'newcomer')->value('organization_id'))->toBe($organizationId);
});

it('files an invited account into the only organization', function () {
    $organizationId = (int) DB::table('organizations')->value('id');

    [$invitation, $plain] = tenancyInvite(Tenancy::admin(), 'invited-one');

    tenancyAccept($invitation, $plain)->assertRedirect(route('overview'));

    expect(User::withoutGlobalScopes()->where('username', 'invited-one')->value('organization_id'))->toBe($organizationId);
});

// --- Several organizations installed: who creates the account decides --------------

it('files an account made on the upstream Users screen into the organization of the account that makes it', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(UserList::class)
        ->set('username', 'acme-newcomer')
        ->set('password', UserFactory::PASSWORD)
        ->call('save')
        ->assertHasNoErrors();

    expect(User::withoutGlobalScopes()->where('username', 'acme-newcomer')->value('organization_id'))->toBe($world['acme']->id);
});

it('files an account a platform administrator makes on the upstream Users screen into the default organization', function () {
    $world = Tenancy::world();
    $defaultId = (int) DB::table('organizations')->where('slug', 'default')->value('id');

    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(UserList::class)
        ->set('username', 'platform-newcomer')
        ->set('password', UserFactory::PASSWORD)
        ->call('save')
        ->assertHasNoErrors();

    expect(User::withoutGlobalScopes()->where('username', 'platform-newcomer')->value('organization_id'))->toBe($defaultId)
        ->and($defaultId)->not->toBe($world['acme']->id);
});

it('files an administrator made on the upstream Users screen outside every organization', function () {
    Tenancy::world();

    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(UserList::class)
        ->set('username', 'new-admin')
        ->set('password', UserFactory::PASSWORD)
        ->set('is_admin', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(User::withoutGlobalScopes()->where('username', 'new-admin')->value('organization_id'))->toBeNull();
});

it('files an invited account into the organization of the account that invited it', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    [$invitation, $plain] = tenancyInvite($manager, 'acme-invited');

    expect($invitation->organization_id)->toBe($world['acme']->id);

    tenancyAccept($invitation, $plain)->assertRedirect(route('overview'));

    expect(User::withoutGlobalScopes()->where('username', 'acme-invited')->value('organization_id'))->toBe($world['acme']->id);
});

it('files an account invited by a platform administrator into the default organization, and an invited administrator nowhere', function () {
    Tenancy::world();
    $platform = Tenancy::admin();
    $defaultId = (int) DB::table('organizations')->where('slug', 'default')->value('id');

    $this->actingAs($platform, 'web');

    [$invitation, $plain] = tenancyInvite($platform, 'platform-invited');
    [$adminInvitation, $adminPlain] = tenancyInvite($platform, 'invited-admin', administrator: true);

    tenancyAccept($invitation, $plain)->assertRedirect(route('overview'));
    tenancyAccept($adminInvitation, $adminPlain)->assertRedirect(route('overview'));

    expect(User::withoutGlobalScopes()->where('username', 'platform-invited')->value('organization_id'))->toBe($defaultId)
        ->and(User::withoutGlobalScopes()->where('username', 'invited-admin')->value('organization_id'))->toBeNull();
});

it('files an account the administrator API creates into the organization that issued the token, else the default one', function () {
    $world = Tenancy::world();
    $acme = $world['acme'];
    $manager = Tenancy::user($acme, SystemRoles::ORGANIZATION_ADMINISTRATOR);
    $defaultId = (int) DB::table('organizations')->where('slug', 'default')->value('id');
    $payload = ['username' => '', 'password' => UserFactory::PASSWORD];

    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer(Tenancy::apiToken($manager)))
        ->postJson('/api/v1/users', ['username' => 'api-acme'] + $payload)
        ->assertCreated();

    app('auth')->forgetGuards();

    $this->withHeaders(Tenancy::bearer(Tenancy::apiToken(Tenancy::admin())))
        ->postJson('/api/v1/users', ['username' => 'api-platform'] + $payload)
        ->assertCreated();

    expect(User::withoutGlobalScopes()->where('username', 'api-acme')->value('organization_id'))->toBe($acme->id)
        ->and(User::withoutGlobalScopes()->where('username', 'api-platform')->value('organization_id'))->toBe($defaultId);
});

// --- Single sign-on ---------------------------------------------------------------

it('files an account single sign-on provisions into the only organization', function () {
    $organizationId = (int) DB::table('organizations')->value('id');
    Setting::put('oidc_new_user_policy', 'active');

    $outcome = app(OidcUserResolver::class)->resolve(tenancyClaims());

    expect($outcome['status'])->toBe('ok')
        ->and($outcome['user']->refresh()->organization_id)->toBe($organizationId);
});

it('files an account single sign-on provisions into the default organization, approved or awaiting approval, but an administrator nowhere', function () {
    Tenancy::world();
    $defaultId = (int) DB::table('organizations')->where('slug', 'default')->value('id');
    Setting::put('oidc_new_user_policy', 'active');

    $active = app(OidcUserResolver::class)->resolve(tenancyClaims());

    Setting::put('oidc_new_user_policy', 'pending');

    $pending = app(OidcUserResolver::class)->resolve(tenancyClaims(['sub' => 'tenancy-subject-2', 'email' => 'second.person@example.com', 'preferred_username' => 'secondperson']));

    Setting::put('oidc_new_user_policy', 'active');
    Setting::put('oidc_default_admin', '1');

    $administrator = app(OidcUserResolver::class)->resolve(tenancyClaims(['sub' => 'tenancy-subject-3', 'email' => 'third.person@example.com', 'preferred_username' => 'thirdperson']));

    expect($active['user']->refresh()->organization_id)->toBe($defaultId)
        ->and($pending['status'])->toBe('pending')
        ->and(User::withoutGlobalScopes()->where('username', 'secondperson')->value('organization_id'))->toBe($defaultId)
        ->and($administrator['user']->refresh()->organization_id)->toBeNull();
});

it('lands a console single sign-in in the default organization through the callback itself', function () {
    Tenancy::world();
    $defaultId = (int) DB::table('organizations')->where('slug', 'default')->value('id');

    tenancyEnableSso();

    $this->withSession([
        OidcService::SESSION_STATE => 'state-value',
        OidcService::SESSION_NONCE => 'tenancy-nonce',
        OidcService::SESSION_VERIFIER => 'verifier-value',
    ])->get(route('login.oidc.callback', ['code' => 'auth-code', 'state' => 'state-value']))
        ->assertRedirect(route('overview'));

    expect(User::withoutGlobalScopes()->where('username', 'ssoperson')->value('organization_id'))->toBe($defaultId);
});

it('lands a client single sign-in in the default organization, and the device it signs in from follows the account', function () {
    Tenancy::world();
    $defaultId = (int) DB::table('organizations')->where('slug', 'default')->value('id');
    $pending = OidcAuthRequest::start(['id' => '730000301', 'uuid' => 'uuid-730000301', 'type' => 'client']);

    tenancyEnableSso(idToken: tenancyIdToken(['nonce' => $pending->nonce]));

    $this->get(route('login.oidc.client-callback', ['code' => 'auth-code', 'state' => $pending->state]))->assertOk();

    expect(User::withoutGlobalScopes()->where('username', 'ssoperson')->value('organization_id'))->toBe($defaultId)
        ->and(Device::withoutGlobalScopes()->where('rustdesk_id', '730000301')->value('organization_id'))->toBe($defaultId);
});

// --- The account limit applies on every path ---------------------------------------

it('refuses an account single sign-on provisions once the default organization is full', function () {
    Tenancy::world();
    tenancyFullDefaultOrganization();
    Setting::put('oidc_new_user_policy', 'active');

    expect(fn () => app(OidcUserResolver::class)->resolve(tenancyClaims()))
        ->toThrow(ValidationException::class);

    expect(User::withoutGlobalScopes()->where('auth_provider', 'oidc')->exists())->toBeFalse();
});

it('says on the login page why a console single sign-in created no account', function () {
    Tenancy::world();
    tenancyFullDefaultOrganization();

    tenancyEnableSso();

    $this->from(route('login'))->withSession([
        OidcService::SESSION_STATE => 'state-value',
        OidcService::SESSION_NONCE => 'tenancy-nonce',
        OidcService::SESSION_VERIFIER => 'verifier-value',
    ])->get(route('login.oidc.callback', ['code' => 'auth-code', 'state' => 'state-value']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    expect(User::withoutGlobalScopes()->where('auth_provider', 'oidc')->exists())->toBeFalse();
});

it('refuses an invited account once the organization of the inviting account is full, and leaves the invitation unclaimed', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    // Acme is full: its technician and its manager are all the places it has.
    $world['acme']->update(['limits' => ['max_users' => 2]]);

    $this->actingAs($manager, 'web');

    [$invitation, $plain] = tenancyInvite($manager, 'acme-late');

    tenancyAccept($invitation, $plain)->assertSessionHasErrors('organization');

    expect(User::withoutGlobalScopes()->where('username', 'acme-late')->exists())->toBeFalse()
        ->and($invitation->fresh()->accepted_at)->toBeNull();

    // A place freed is a place the same invitation can take.
    $world['acme']->update(['limits' => ['max_users' => 5]]);

    tenancyAccept($invitation->fresh(), $plain)->assertRedirect(route('overview'));

    expect(User::withoutGlobalScopes()->where('username', 'acme-late')->value('organization_id'))->toBe($world['acme']->id);
});

it('refuses an invited account when the organization of the invitation is disabled', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    [$invitation, $plain] = tenancyInvite($manager, 'acme-disabled');

    // Written straight to the table — disabling through the model would suspend the
    // inviting account, and the invitation would be refused for that reason instead.
    DB::table('organizations')->where('id', $world['acme']->id)->update(['is_active' => false]);
    OrganizationRegistry::flush();

    tenancyAccept($invitation, $plain)->assertSessionHasErrors('organization');

    expect(User::withoutGlobalScopes()->where('username', 'acme-disabled')->exists())->toBeFalse()
        ->and($invitation->fresh()->accepted_at)->toBeNull();
});

it('refuses an account a platform administrator makes on the upstream Users screen once the default organization is full', function () {
    Tenancy::world();
    tenancyFullDefaultOrganization();

    $this->actingAs(Tenancy::admin(), 'web');

    Livewire::test(UserList::class)
        ->set('username', 'platform-late')
        ->set('password', UserFactory::PASSWORD)
        ->call('save')
        ->assertHasErrors('organization');

    expect(User::withoutGlobalScopes()->where('username', 'platform-late')->exists())->toBeFalse();
});
