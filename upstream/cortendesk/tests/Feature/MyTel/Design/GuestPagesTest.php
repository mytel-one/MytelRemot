<?php

it('gives each signed-out page one heading of the first level: the title in its card', function () {
    // The slogan beside the card is a promise, not the title of a page, and on a
    // phone the stage that holds it is not shown at all.
    $login = $this->get('/login')->assertOk()->getContent();

    expect(substr_count($login, '<h1'))->toBe(1)
        ->and($login)->toContain('<h1 class="rd-auth-title">')
        ->and($login)->toContain('<p class="mytel-auth-hero-title">')
        ->and($login)->not->toContain('<h4 class="rd-auth-title">');

    $downloads = $this->get(route('downloads.index'))->assertOk()->getContent();

    expect(substr_count($downloads, '<h1'))->toBe(1)
        ->and($downloads)->toContain('<p class="mytel-auth-hero-title">');
});

it('offers the language and the theme on the signed-out pages, as the console does', function () {
    $page = $this->get('/login')->assertOk()->getContent();

    expect($page)->toContain('rd-lang-menu')
        ->and($page)->toContain('data-rd-toggle="theme"')
        // The corner from the tablet width up, the row of the lock-up on a phone.
        ->and($page)->toContain('position-absolute top-0 end-0 p-3 d-none d-lg-block rd-auth-tools')
        ->and($page)->toContain('d-lg-none');
});
