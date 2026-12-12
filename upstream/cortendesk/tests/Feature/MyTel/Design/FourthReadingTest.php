<?php

use Illuminate\Support\Facades\File;

/*
 * The fourth reading: what a reader of the shots of the third pass saw at the
 * edge of a row. A sheet cannot tell where a row wraps, so nothing that stands
 * between two things may be drawn on the start of the second of them; a sheet
 * stops where the padding of its box begins; and a line that takes the
 * direction of its first strong character must not be given a mark for that
 * character.
 */

// --- the sidebar ----------------------------------------------------------------

it('ends the sheet of the menu at the edge of the menu, solid under its mark', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $shell = File::get(public_path('assets/js/shell.js'));

    expect($theme)->toMatch('/\.rd-sidebar-scroll \{[^}]*margin-bottom: 1\.5rem;[^}]*padding-block: 0;/s')
        ->not->toContain('padding-block: 0 1.5rem;')
        ->toMatch('/\.rd-sidebar-scroll > \.rd-scrollcue \{[^}]*linear-gradient\(to bottom, transparent,[^}]*50%\);\s*\}/s')
        ->and($shell)->toContain("sheet.classList.add('rd-scrollcue-mark')");
});

// --- the actions of a strategy --------------------------------------------------

it('leaves no rule on the actions of a strategy that can stand for nothing at the start of a row', function () {
    $view = File::get(resource_path('views/livewire/strategy-list.blade.php'));

    expect($view)->toContain('d-flex flex-wrap justify-content-end column-gap-3 row-gap-1')
        ->toContain('class="text-danger ms-1"')
        ->not->toContain('border-start ps-2');
});

// --- the address books ----------------------------------------------------------

it('gives the name of a book an island of its own after the mark of the row', function () {
    $view = File::get(resource_path('views/livewire/address-book-manager.blade.php'));
    $overlay = File::get(public_path('assets/css/mytel-rtl.css'));

    expect($view)->toContain('<i class="ri-contacts-book-2-line me-1"></i><bdi>{{ $b->name }}</bdi>')
        ->toContain('<i class="ri-user-line me-1"></i><bdi>')
        ->and($overlay)->toContain(':where([dir="rtl"]) .text-truncate:not(:has([dir], bdi)) {');
});

// --- dialogs and the tiles of the device page ----------------------------------

it('gives the sheet after the body of a dialog the height and the mark of the menu', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $shell = File::get(public_path('assets/js/shell.js'));

    expect($theme)->toMatch('/\.modal-body \+ \.rd-scrollcue \{[^}]*height: 2\.25rem;[^}]*margin-top: -2\.25rem;[^}]*50%\);\s*\}/s')
        ->toContain('.modal-body + .rd-scrollcue-mark {')
        ->and($shell)->toContain("box.classList.contains('rd-sidebar-scroll') || after");
});

it('dims the page behind a dialog of the devices page as behind every other dialog, in each theme', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.modal-backdrop \{[^}]*--bs-backdrop-opacity: 0\.62;/s')
        ->toMatch('/html\[data-bs-theme="light"\] \.modal-backdrop \{[^}]*--bs-backdrop-opacity: 0\.5;/s')
        ->toMatch('/\.modal\.rd-scrim::before \{[^}]*opacity: 0\.62;/s')
        ->toMatch('/html\[data-bs-theme="light"\] \.modal\.rd-scrim::before \{[^}]*opacity: 0\.5;/s');
});

it('lets the line of the action of a tile give before the tile runs over its edge', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $view = File::get(resource_path('views/livewire/device-detail.blade.php'));

    expect($theme)->toMatch('/:root \.rd-dd-tile-action \{[^}]*flex: 0 1 auto;[^}]*text-overflow: ellipsis;/s')
        ->and($view)->toContain('rd-dd-tile-action ms-auto" title="{{ __(\'shares.new_share\') }}"');
});

// --- the share page -------------------------------------------------------------

it('gives the share page the mark of the tab in every form the other pages have it', function () {
    $view = File::get(resource_path('views/share.blade.php'));

    expect($view)->toContain('rel="icon" type="image/png" sizes="192x192" href="{{ \App\Support\Asset::url(\'assets/images/brand/icon-192.png\') }}"')
        ->toContain('rel="apple-touch-icon" href="{{ \App\Support\Asset::url(\'assets/images/brand/apple-touch-icon.png\') }}"');
});
