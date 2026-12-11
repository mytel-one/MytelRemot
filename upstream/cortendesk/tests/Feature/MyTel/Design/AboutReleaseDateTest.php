<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| The release date in the About box
|--------------------------------------------------------------------------
| The About box shows a release date under the version. The tree carries the date of its
| own last release (the RELEASED file); the product image names its version over the
| tree's, through the environment. It must not show the tree's date under another number:
| the first private installation showed "1.0.0" over the date of the upstream release.
*/

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

it('shows no release date under a version that has none', function () {
    config(['cortendesk.api_version' => '1.0.0', 'cortendesk.released_at' => null]);

    $this->get('/account')->assertOk()
        ->assertSee('1.0.0', false)
        ->assertDontSee('rd-about-released', false);
});

it('shows the release date of the version when it has one', function () {
    config(['cortendesk.api_version' => '1.0.0', 'cortendesk.released_at' => '2026-12-11']);

    $this->get('/account')->assertOk()->assertSee('rd-about-released', false);
});

it('writes the day for a Persian reader on the Jalali calendar', function () {
    config(['cortendesk.api_version' => '1.0.0', 'cortendesk.released_at' => '2026-12-11']);

    $this->actingAs(User::factory()->admin()->create(['locale' => 'fa']))
        ->get('/account')->assertOk()
        ->assertSee('rd-about-released', false)
        ->assertSee('۲۰ آذر ۱۴۰۵', false)
        ->assertDontSee('دیسامبر', false);
});

it('shows the version as one left-to-right island with Latin digits, in Persian too', function () {
    // A version is a technical identifier: it keeps its Latin digits inside a Persian line
    // (docs/LOCALIZATION.md), as one piece that the line cannot take apart.
    config(['cortendesk.api_version' => '1.0.0', 'cortendesk.released_at' => null]);

    $this->actingAs(User::factory()->admin()->create(['locale' => 'fa']))
        ->get('/account')->assertOk()
        ->assertSee('<div class="rd-about-version">نسخه <bdi class="mytel-id">1.0.0</bdi></div>', false);
});

it('takes the date from the environment when one is named there, and an empty value hides it', function () {
    // The configuration file is read again for each value, as on a start of the application.
    $read = function (?string $value) {
        if ($value === null) {
            putenv('CORTENDESK_RELEASED_AT');
        } else {
            putenv('CORTENDESK_RELEASED_AT='.$value);
        }

        return (require base_path('config/cortendesk.php'))['released_at'];
    };
    $inFile = trim((string) file_get_contents(base_path('RELEASED')));

    expect($read('2026-12-11'))->toBe('2026-12-11')
        ->and($read(''))->toBeNull()
        ->and($read(null))->toBe($inFile === '' ? null : $inFile);

    putenv('CORTENDESK_RELEASED_AT');
});
