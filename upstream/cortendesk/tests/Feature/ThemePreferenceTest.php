<?php

use App\Livewire\AccountProfile;
use App\Models\User;
use App\Support\Asset;
use Livewire\Livewire;

/*
 * The console theme is saved on the user, so it holds in every tab, browser
 * and device (issue #94). It used to live in sessionStorage and reset with
 * every new tab.
 */

it('renders dark for a user who never picked a theme', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertSee('data-bs-theme="dark" data-rd-theme-pref="dark"', false);
});

it('renders the saved light theme on the server, with no client step', function () {
    $this->actingAs(User::factory()->create(['theme' => 'light']))
        ->get('/')
        ->assertOk()
        ->assertSee('data-bs-theme="light" data-rd-theme-pref="light"', false);
});

it('hands "system" to the browser to resolve', function () {
    $this->actingAs(User::factory()->create(['theme' => 'system']))
        ->get('/devices')
        ->assertOk()
        ->assertSee('data-rd-theme-pref="system"', false);
});

it('saves the topbar switch', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/account/theme', ['theme' => 'light'])
        ->assertNoContent();

    expect($user->fresh()->theme)->toBe('light');
});

it('rejects an unknown theme', function () {
    $user = User::factory()->create(['theme' => 'dark']);

    $this->actingAs($user)
        ->post('/account/theme', ['theme' => 'neon'])
        ->assertSessionHasErrors('theme');

    expect($user->fresh()->theme)->toBe('dark');
});

it('requires a signed-in user', function () {
    $this->post('/account/theme', ['theme' => 'light'])->assertRedirect(route('login'));
});

it('saves the choice from My Account and tells the page', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(AccountProfile::class)
        ->assertSet('theme', 'dark')
        ->set('theme', 'system')
        ->assertDispatched('rd-theme', theme: 'system');

    expect($user->fresh()->theme)->toBe('system');
});

it('brings the appearance selector in step when the top bar switch changed the theme', function () {
    // The switch applies and saves the theme on its own and used to tell the
    // component nothing: the selector kept the theme of the moment the page was
    // loaded, so on a dark page it showed "Light" as the one chosen.
    $user = User::factory()->create(['theme' => 'dark']);
    $page = Livewire::actingAs($user)->test(AccountProfile::class)->assertSet('theme', 'dark');

    // What the switch does, the way shell.js does it.
    $this->actingAs($user)->postJson('/account/theme', ['theme' => 'light'])->assertNoContent();

    // What the page hands the component once it has seen the page change.
    $page->set('theme', 'light')
        ->assertSet('theme', 'light')
        ->assertDispatched('rd-theme', theme: 'light');

    expect($user->fresh()->theme)->toBe('light');
});

it('makes the account page follow the theme the top bar switch applies', function () {
    // The page writes the theme it applies on <html>; the script of the account
    // page watches that attribute. Livewire ships it inside an attribute of the
    // component, where quotes are written as entities.
    $html = html_entity_decode($this->actingAs(User::factory()->create())->get(route('account'))->assertOk()->getContent(), ENT_QUOTES | ENT_HTML5);

    expect($html)->toContain("attributeFilter: ['data-rd-theme-pref']")
        ->and($html)->toContain('$wire.set(\'theme\', theme)');
});

it('uses the saved theme on the web client page too', function () {
    $this->actingAs(User::factory()->create(['theme' => 'light']))
        ->get('/webclient')
        ->assertOk()
        ->assertSee('data-bs-theme="light"', false);
});

it('renders every saved theme on the web client page, which has no switch of its own', function (string $theme, string $shown) {
    // The browser client follows the attribute the server prints, as every console page does: a
    // reader who chose the dark theme gets the dark client. "system" is handed to theme-init.js,
    // which settles it before the first paint, so the server prints its own default until then.
    $page = $this->actingAs(User::factory()->create(['theme' => $theme]))
        ->get('/webclient')
        ->assertOk()
        ->assertSee(sprintf('data-bs-theme="%s" data-rd-theme-pref="%s"', $shown, $theme), false)
        ->assertSee(Asset::url('assets/js/theme-init.js'), false)
        ->getContent();

    expect(strpos($page, 'assets/js/theme-init.js'))->toBeLessThan(strpos($page, '/rdclient/app.css'));
})->with([
    'dark' => ['dark', 'dark'],
    'light' => ['light', 'light'],
    'system, left to the browser' => ['system', 'dark'],
]);
