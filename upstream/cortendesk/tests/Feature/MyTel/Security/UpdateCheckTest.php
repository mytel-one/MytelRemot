<?php

use App\Support\UpdateChecker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/*
|--------------------------------------------------------------------------
| The update check is off until it is switched on
|--------------------------------------------------------------------------
| A self-hosted installation must not depend on, or report to, anyone's
| infrastructure. When an operator does switch the check on, it reads the
| VERSION file of this product (config/brand.php) and nothing else.
*/

afterEach(fn () => Cache::forget('cortendesk.latest_version'));

it('is off by default, whatever the inherited setting says', function () {
    // Left over from the upstream console, where the check was on by default.
    config(['cortendesk.update_check' => true]);

    expect(UpdateChecker::enabled())->toBeFalse();
});

it('reports nothing while it is off, even a version cached earlier', function () {
    config(['cortendesk.api_version' => '1.0.0']);
    Cache::put('cortendesk.latest_version', '9.9.9', now()->addHour());
    Http::fake();

    expect(UpdateChecker::latestVersion())->toBeNull()
        ->and(UpdateChecker::upgradeAvailable())->toBeNull();

    Http::assertNothingSent();
});

it('reads the version file of this product and never of an upstream project', function () {
    $url = UpdateChecker::versionUrl();

    expect($url)->toBe(config('brand.update_check_url'))
        ->and(parse_url($url, PHP_URL_HOST))->toBe('raw.githubusercontent.com')
        ->and(parse_url($url, PHP_URL_PATH))->toContain('/mytel-one/MytelRemot/')
        ->and($url)->not->toContain('marcpope')
        ->not->toContain('cortendesk');
});

it('links release notes to the releases of this product', function () {
    expect(UpdateChecker::releaseNotesUrl('1.2.3'))->toBe(config('brand.releases_url').'/tag/v1.2.3');
});

it('asks the configured address once, when it is on', function () {
    config([
        'brand.update_check' => true,
        'brand.update_check_url' => 'https://versions.example.com/VERSION',
        'cortendesk.api_version' => '1.0.0',
    ]);
    Http::fake(['versions.example.com/*' => Http::response('1.2.3')]);

    // Outside the test environment the check does reach the network.
    $this->app->detectEnvironment(fn () => 'production');

    expect(UpdateChecker::latestVersion())->toBe('1.2.3')
        ->and(UpdateChecker::upgradeAvailable())->toBe('1.2.3');

    // Cached: the second lookup asked nothing.
    UpdateChecker::latestVersion();

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://versions.example.com/VERSION');
});

it('makes no request while it is off, outside the test environment too', function () {
    config(['brand.update_check' => false, 'brand.update_check_url' => 'https://versions.example.com/VERSION']);
    Http::fake();

    $this->app->detectEnvironment(fn () => 'production');

    expect(UpdateChecker::latestVersion())->toBeNull();

    Http::assertNothingSent();
});
