<?php

use App\Models\Setting;
use App\Models\User;

/*
 * The console shows the product it is configured as, in the direction its
 * language reads, with no upstream brand left on the pages the MyTel theme
 * owns.
 */

function mytelOwnedViews(): array
{
    $views = [
        'overview.blade.php', 'webclient.blade.php', 'setup/index.blade.php',
        'auth/email-challenge.blade.php', 'auth/invite.blade.php', 'auth/login.blade.php',
        'auth/oidc-client-result.blade.php', 'auth/password-request.blade.php',
        'auth/password-reset.blade.php', 'auth/two-factor-challenge.blade.php',
    ];

    foreach (glob(resource_path('views/layouts').'/{,partials/}*.blade.php', GLOB_BRACE) ?: [] as $file) {
        $views[] = substr($file, strlen(resource_path('views')) + 1);
    }

    return $views;
}

it('carries the product name from the brand configuration', function () {
    config(['brand.name' => 'Harbour Remote']);

    // Signed out first: a signed-in visitor is redirected away from the form.
    $this->get('/login')
        ->assertOk()
        ->assertSee('<title>'.__('common.sign_in').' | Harbour Remote</title>', false)
        ->assertSee('Harbour <em>Remote</em>', false);

    $this->actingAs(User::factory()->admin()->create())->get('/')
        ->assertOk()
        ->assertSee('<title>'.__('common.overview').' | Harbour Remote</title>', false)
        ->assertSee('<html lang="en" dir="ltr"', false)
        ->assertSee('Harbour <em>Remote</em>', false);
});

it('names the client page after the product and points it the way the locale reads', function () {
    $this->actingAs(User::factory()->create())->get('/webclient')
        ->assertOk()
        ->assertSee('<title>'.config('brand.name').' '.__('common.web_client').'</title>', false);
});

it('prints the direction from the locale on every layout it owns', function () {
    auth()->setUser(User::factory()->admin()->create());

    // Rendered with the locale set directly, so the result does not depend on
    // which languages this build has registered.
    foreach (['layouts.app', 'layouts.guest'] as $layout) {
        foreach (['fa' => 'rtl', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);

            expect(view($layout)->render())->toContain('<html lang="'.$locale.'" dir="'.$dir.'"');
        }
    }

    app()->setLocale('en');
});

it('serves the pages in the direction the language menu settles on', function (string $locale, string $dir) {
    if (! array_key_exists($locale, User::LOCALES)) {
        $this->markTestSkipped('The '.$locale.' locale is not registered in this build.');
    }

    $html = '<html lang="'.$locale.'" dir="'.$dir.'"';

    $this->get('/login', ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee($html, false);

    $this->actingAs(User::factory()->admin()->create(['locale' => $locale]))
        ->get('/', ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee($html, false);

    $this->get('/webclient', ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee($html, false);
})->with(['Persian' => ['fa', 'rtl'], 'English' => ['en', 'ltr']]);

it('gives the theme attribute only the two values a stylesheet knows', function (string $preference) {
    $user = User::factory()->admin()->create(['theme' => $preference]);

    $html = $this->actingAs($user)->get('/')->assertOk()->getContent();

    expect($html)->toContain('data-rd-theme-pref="'.$preference.'"');
    preg_match('/<html[^>]*data-bs-theme="([^"]*)"/', $html, $match);
    expect($match[1] ?? null)->toBeIn(['dark', 'light']);

    if ($preference !== 'system') {
        expect($html)->toContain('data-bs-theme="'.$preference.'" data-rd-theme-pref="'.$preference.'"');
    }
})->with(['dark', 'light', 'system']);

it('writes only those two values in the pre-paint theme script', function () {
    preg_match_all("/setAttribute\('data-bs-theme',\s*'([^']+)'/", file_get_contents(public_path('assets/js/theme-init.js')), $matches);

    expect($matches[1])->not->toBeEmpty()->each->toBeIn(['dark', 'light']);
});

it('shows the quick-connect bar only when the built-in client is the client', function (bool $builtIn) {
    config(['cortendesk.native_webclient' => $builtIn]);

    $page = $this->actingAs(User::factory()->create())->get('/')->assertOk();

    $page->{$builtIn ? 'assertSee' : 'assertDontSee'}('id="mytel-quick-id"', false);
    $page->{$builtIn ? 'assertSee' : 'assertDontSee'}('name="id" dir="ltr"', false);
})->with(['built-in client' => true, 'external client page' => false]);

it('links the installer builder only when the operator set one', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/')->assertOk()
        ->assertDontSee('Build Installers')
        ->assertDontSee('rdgen.crayoneater.org');

    Setting::put('rdgen_url', 'https://builder.example.test');

    $this->get('/')->assertOk()
        ->assertSee('Build Installers')
        ->assertSee('https://builder.example.test');
});

it('leaves no sponsor link and no upstream brand on the pages it renders', function () {
    $admin = User::factory()->admin()->create();

    // Signed out first: a signed-in visitor is redirected away from the form.
    $signIn = $this->get('/login')->assertOk()->getContent();
    $console = $this->actingAs($admin)->get('/')->assertOk()->getContent();

    expect($console)->not->toContain('cortendesk.com')
        ->and($console)->not->toContain('sponsor')
        ->and($console)->not->toContain('cortendesk-sm')
        ->and($console)->not->toContain('figtree')
        ->and($console)->not->toContain('github.com/sponsors')
        ->and($signIn)->not->toContain('CortenDesk');

    // The AGPL credit in the About box is the one place the upstream project
    // is named: one sentence, one link to the project, one to its author.
    expect(substr_count($console, 'CortenDesk'))->toBe(1)
        ->and(substr_count($console, 'marcpope'))->toBe(2)
        ->and($console)->toContain('GNU AGPL-3.0')
        ->and($console)->toContain('id="rd-about"');

    $staff = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();

    expect($staff)->not->toContain('CortenDesk')
        ->and($staff)->not->toContain('marcpope')
        ->and($staff)->not->toContain('id="rd-about"');
});

it('keeps the upstream brand out of the view files it owns', function () {
    $needles = ['CortenDesk', 'cortendesk.com', 'marcpope', 'cortendesk-sm', 'cortendesk-logo', 'login-bkg', 'sponsor', 'figtree'];
    $offences = [];

    foreach (mytelOwnedViews() as $view) {
        $source = file_get_contents(resource_path('views/'.$view));

        foreach ($needles as $needle) {
            if (str_contains($source, $needle)) {
                $offences[] = $view.': '.$needle;
            }
        }
    }

    expect($offences)->toBe([]);
});

it('follows the release notes wherever the product publishes them', function () {
    config(['brand.releases_url' => 'https://releases.example.test/releases']);

    $html = $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()->getContent();

    // One page per version, addressed the way a release host does: <base>/tag/v<version>.
    expect($html)->toContain('https://releases.example.test/releases/tag/v'.config('cortendesk.api_version'))
        ->and($html)->toContain('https://releases.example.test/releases"');
});

it('links only stylesheets, fonts and images that exist', function () {
    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
    preg_match_all("/Asset::url\('([^']+)'\)/", $layout, $matches);

    // The assets this theme ships. The vendored libraries under assets/vendor
    // are left out of the test container by its own sync, not by this branch.
    $mine = array_filter(
        $matches[1],
        fn (string $path) => preg_match('#^(?:assets/(?:css/mytel(?:-|\.)|fonts/|images/brand/)|favicon\.ico$)#', $path) === 1
    );
    $missing = array_filter($mine, fn (string $path) => ! is_file(public_path($path)));

    expect($missing)->toBe([])
        ->and($mine)->toContain('assets/css/mytel-tokens.css')
        ->toContain('assets/css/mytel-fonts.css')
        ->toContain('assets/css/mytel.css')
        ->toContain('assets/css/mytel-rtl.css');
});

it('defines every string it uses, and nothing it does not', function () {
    $defined = array_keys(require lang_path('en/mytel_ui.php'));
    $used = [];

    foreach (mytelOwnedViews() as $view) {
        preg_match_all("/__\('mytel_ui\.(\w+)'/", file_get_contents(resource_path('views/'.$view)), $matches);
        array_push($used, ...$matches[1]);
    }

    expect(array_diff($defined, $used))->toBe([])
        ->and(array_diff($used, $defined))->toBe([]);

    // The product name is never written in a translation: it arrives as :product.
    $values = implode('
', array_values(require lang_path('en/mytel_ui.php')));

    expect($values)->not->toContain((string) config('brand.name'))
        ->and($values)->toContain(':product');
});
