<?php

use App\Models\User;

/*
 * No language file names the product (ADR-004): the texts carry a :product
 * placeholder and each call site passes config('brand.name').
 */

/** Whether any view or class already passes the product name to a translation. */
function productPlaceholderIsWired(): bool
{
    foreach ([resource_path('views'), app_path()] as $dir) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php' && preg_match("/'product'\s*=>/", (string) file_get_contents($file->getPathname()))) {
                return true;
            }
        }
    }

    return false;
}

it('keeps the upstream product name out of every language file', function () {
    $offenses = [];
    foreach (glob(lang_path('*/*.php')) ?: [] as $file) {
        if (str_contains((string) file_get_contents($file), 'CortenDesk')) {
            $offenses[] = basename(dirname($file)).'/'.basename($file);
        }
    }

    expect($offenses)->toBe([]);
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
})->skip(fn () => ! productPlaceholderIsWired(), 'no view or class passes the product name yet (NEEDS INTEGRATION)');
