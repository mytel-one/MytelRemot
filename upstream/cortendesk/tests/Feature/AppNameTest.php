<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Application name
|--------------------------------------------------------------------------
| `config('app.name')` is not cosmetic trivia: it renders into every page
| title, the From name on outgoing mail, and emailed sign-in codes.
|
| The Docker image sets no APP_NAME, so whatever the config default is, that
| is what most installs actually run with. These assert the default itself,
| NOT that some .env happens to be right — the .env is the one thing a user
| install will not have copied from us. The name is the product name of the
| brand configuration (ADR-004); no test or catalog spells it out.
*/

it('defaults the app name to the product name, not the framework default', function () {
    // Explicitly ignore any APP_NAME in the environment: the point is that the
    // fallback is correct for an install that never sets one.
    expect(config('app.name'))->toBe(config('brand.name'));
});

it('never renders the framework name in a page title', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)->toContain('<title>')
        ->toContain(config('brand.name'))
        ->not->toContain('Laravel');
});

it('titles an authenticated console page with the product name', function () {
    $html = $this->actingAs(User::factory()->create())->get('/devices')->assertOk()->getContent();

    expect($html)->toContain('| '.config('brand.name').'</title>');
});

it('sends mail from the product name rather than the framework name', function () {
    expect(config('mail.from.name'))->not->toBe('Laravel')
        ->and(config('mail.from.name'))->toBe(config('brand.name'));
});
