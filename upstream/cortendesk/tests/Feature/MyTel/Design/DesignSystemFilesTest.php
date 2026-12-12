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

it('gives the control at each end of a group its corner back in right-to-left', function () {
    // Bootstrap's left-to-right build squares the corners of a control that face
    // its neighbour, and block 1 of the overlay squares the other pair: in
    // right-to-left every field with an add-on and every button of a group were
    // square on all four. The theme names the corner of each control; the
    // hand-written part of the overlay gives it back at the two ends.
    expect(mytelStylesheet('mytel.css'))
        ->toContain('--mytel-corner: var(--mytel-radius-sm)')
        ->toContain('--mytel-corner: var(--bs-btn-border-radius)')
        ->and(mytelStylesheet('mytel-rtl.css'))
        ->toContain(':is(.input-group, .btn-group) > :is(.form-control, .form-select, .input-group-text, .btn):is(:first-child, .btn:first-of-type)')
        ->toContain('border-start-start-radius: var(--mytel-corner, 0) !important')
        ->toContain(':is(.input-group, .btn-group) > :is(.form-control, .form-select, .input-group-text, .btn):is(:last-child, .btn:last-of-type)')
        ->toContain('border-end-end-radius: var(--mytel-corner, 0) !important');
});

it('ends the mono stack in the Persian face, so that a Persian word inside it keeps that face', function () {
    // The mono stack has no Persian letters: without the face in front of its last entry, the
    // Persian word of the About version line came from the browser's typewriter face.
    expect(mytelStylesheet('mytel.css'))
        ->toContain('html[lang="fa"] {')
        ->toContain('--mytel-font-mono: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", "Vazirmatn", monospace')
        ->toContain('html[lang="fa"] :is(.rd-mono, .rd-about-version, .rd-sidebar-version-num)');
});

it('puts the hint and the digits of the quick-connect field next to its icon in right-to-left', function () {
    // The field takes an identifier and stays left-to-right, so the start of its line is
    // the far end of the page: in Persian its hint sat there, away from its icon. The rule
    // stands after the one that gives the field the start of its line, and wins by order.
    $rtl = mytelStylesheet('mytel-rtl.css');
    $start = strpos($rtl, ':where([dir="rtl"]) :is(.mytel-code, .rd-codechip, .mytel-quick-field .form-control) {
    text-align: start;
}');
    $end = strpos($rtl, ':where([dir="rtl"]) .mytel-quick-field .form-control {
    padding-inline: 0.875rem 2.5rem;
    text-align: end;
}');

    expect($start)->toBeInt()
        ->and($end)->toBeGreaterThan($start);
});

it('keeps the two widths of the lists with row actions in one place', function () {
    // A list with row actions holds one line from 1160 px of its wrapper and wraps, with the cells
    // closer, below it. With one line from 1000 px the devices list was wider than its wrapper at
    // windows up to 1440 px and lost its last actions. The comment above the rules names both.
    $css = mytelStylesheet('mytel.css');

    preg_match_all('/^@container ([^{]+) \{$/m', $css, $queries);

    expect($queries[1])->toBe(['(width >= 1000px)', '(width < 1160px)', '(width >= 1160px)'])
        ->and($css)->toContain('1000 px — from there the rows of a list are as tall as each other')
        ->toContain('1160 px — from there every value cell holds one line with its full padding')
        ->toContain('@container (width < 1160px) {
    .table:has(td.rd-rowact) > :not(caption) > * > * {
        padding-inline: 0.5rem;
    }
')
        // Below 1160 px a device keeps its name on one line; its second line takes the
        // room of its own text up to a cap and a second line beyond it, in its own direction.
        ->toContain('td:has(> .rd-cell-title) > .rd-cell-sub {
        max-width: 15rem;
        unicode-bidi: plaintext;');
});

it('ships the brand images and the favicon the layouts point at', function () {
    foreach (['favicon.ico', 'assets/images/brand/icon-192.png', 'assets/images/brand/apple-touch-icon.png'] as $path) {
        expect(is_file(public_path($path)))->toBeTrue($path);
    }
});
