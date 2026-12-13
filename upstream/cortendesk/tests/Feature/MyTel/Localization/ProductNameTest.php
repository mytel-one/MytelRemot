<?php

use App\Models\User;
use App\Support\ProductNameLoader;

/*
 * No language file names the product (ADR-004): the texts carry a :product
 * placeholder and ProductNameLoader fills it with config('brand.name'). Since
 * 2026-12-13 the name the client has upstream is kept out as well; the keys of
 * the lines keep it, in lower case, and are never shown.
 */

it('keeps the upstream product names out of every language file', function () {
    $offenses = [];
    foreach (glob(lang_path('*/*.php')) ?: [] as $file) {
        $text = (string) file_get_contents($file);
        if (str_contains($text, 'CortenDesk') || str_contains($text, 'RustDesk')) {
            $offenses[] = basename(dirname($file)).'/'.basename($file);
        }
    }

    expect($offenses)->toBe([]);
});

it('fills the product placeholder when a line is loaded', function () {
    config(['brand.name' => 'Example Remote']);

    expect(app('translator')->getLoader())->toBeInstanceOf(ProductNameLoader::class)
        ->and(__('common.cortendesk'))->toBe('Example Remote')
        ->and(__('settings.needs_cortendesk_server_1_1'))
        ->toBe('Needs Example Remote Server 1.1.0 or later linked to this console.');
});

it('leaves other placeholders alone', function () {
    config(['brand.name' => 'Example Remote']);
    $lines = app('translator')->getLoader()->load('en', 'diagnostics');

    expect($lines['app_version'])->toBe('Example Remote v:version');
});

it('never shows the product placeholder to the user', function () {
    foreach (['/login', '/downloads'] as $url) {
        expect($this->get($url)->assertOk()->getContent())->not->toContain(':product');
    }

    $admin = User::factory()->create(['is_admin' => true]);
    $pages = ['/', '/devices', '/address-books', '/groups', '/strategies', '/users', '/settings', '/client-downloads',
        '/setup', '/diagnostics', '/logs/connections', '/logs/console', '/roles', '/account', '/account/two-factor', '/webclient'];
    foreach ($pages as $url) {
        expect($this->actingAs($admin)->get($url)->assertOk()->getContent())->not->toContain(':product');
    }
});
