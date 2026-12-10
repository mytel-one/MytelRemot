<?php

/*
 * The design-system stylesheets as they ship in public/assets/css. The
 * source of the tokens and of the generated part of the right-to-left overlay
 * lives in design-system/, outside the application directory.
 */

function mytelStylesheet(string $name): string
{
    return file_get_contents(public_path('assets/css/'.$name));
}

it('ships the design tokens verbatim', function () {
    $source = dirname(base_path(), 2).'/design-system/tokens.css';

    if (! is_file($source)) {
        $this->markTestSkipped('design-system/ is not part of this run.');
    }

    expect(mytelStylesheet('mytel-tokens.css'))->toBe(file_get_contents($source));
});

it('keeps the stylesheets well formed', function (string $name) {
    $css = mytelStylesheet($name);

    expect(substr_count($css, '{'))->toBe(substr_count($css, '}'))
        ->and($css)->not->toContain('+ ""');
})->with(['mytel-tokens.css', 'mytel-fonts.css', 'mytel.css', 'mytel-rtl.css']);

it('carries the direction on the html element itself', function () {
    $rtl = mytelStylesheet('mytel-rtl.css');

    // ":where([dir="rtl"]) html ..." can never match: the direction is on html.
    expect($rtl)->not->toContain(':where([dir="rtl"]) html')
        ->toContain('html:where([dir="rtl"])[data-rd-sidebar="offcanvas"] .rd-topbar')
        ->toContain('html:where([dir="rtl"])[data-rd-sidebar="condensed"] .rd-topbar')
        ->toContain('html:where([dir="rtl"])[data-rd-sidebar="offcanvas"] .rd-sidebar');
});

it('declares the brand faces and the four Persian weights', function () {
    $fonts = mytelStylesheet('mytel-fonts.css');

    foreach (['Regular', 'Medium', 'SemiBold', 'Bold'] as $weight) {
        expect($fonts)->toContain('../fonts/vazirmatn/Vazirmatn-'.$weight.'.woff2');
    }

    expect($fonts)->toContain('../fonts/estedad/Estedad-VF.woff2')
        ->toContain('../fonts/roboto/Roboto-VF-latin.woff2')
        ->toContain('font-display: swap');

    foreach (['estedad/Estedad-VF.woff2', 'roboto/Roboto-VF-latin.woff2'] as $file) {
        expect(is_file(public_path('assets/fonts/'.$file)))->toBeTrue($file);
    }
});

it('gives Persian its own line height and never letter-spaces it', function () {
    expect(mytelStylesheet('mytel.css'))
        ->toContain('html[lang="fa"] body')
        ->toContain('font-family: var(--mytel-font-persian)')
        ->and(mytelStylesheet('mytel-rtl.css'))
        ->toContain('html[lang="fa"] *')
        ->toContain('letter-spacing: normal !important');
});

it('ships the brand images and the favicon the layouts point at', function () {
    foreach (['favicon.ico', 'assets/images/brand/icon-192.png', 'assets/images/brand/apple-touch-icon.png'] as $path) {
        expect(is_file(public_path($path)))->toBeTrue($path);
    }
});
