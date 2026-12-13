<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

/*
 * The ninth fix: the hint of a search field on a phone. The hint lists what the
 * search reads, and at 390 px, where the search of the devices shares its line
 * with the button of the filters, the browser cut it with an ellipsis in the
 * middle of a word. The shell script measures the hint against its field now and
 * stands the short word of the page in where the whole hint does not fit; where
 * it fits, the whole hint stays. These tests hold the parts the script reads.
 */

function ninthFixAdmin(string $locale = 'en'): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

it('carries the short word of a search on the root of the pages of the console', function () {
    // In the language of the page: the script reads it from the root, not from a field.
    $this->actingAs(ninthFixAdmin('en'))->get('/devices')
        ->assertOk()
        ->assertSee('data-rd-search-short="Search…"', false);

    app()->setLocale('fa');
    $this->actingAs(ninthFixAdmin('fa'))->get('/devices')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('data-rd-search-short="جست‌وجو…"', false);
});

it('has the short word in every language of the console', function () {
    foreach (File::directories(lang_path()) as $directory) {
        $file = $directory.DIRECTORY_SEPARATOR.'common.php';
        if (! is_file($file)) {
            continue;
        }

        $common = include $file;

        // One word with an ellipsis, so that it fits the narrowest field.
        expect($common)->toHaveKey('search_short')
            ->and($common['search_short'])->toMatch('/^.*…$/u')->not->toContain(' ');
    }
});

it('finds every search field of the console', function () {
    // The script asks for input[type="search"]: a field of another type would keep a cut hint.
    $fields = 0;
    foreach (File::allFiles(resource_path('views')) as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        $found = preg_match_all('/<input\b[^>]*SearchHint::placeholder\([^>]*>/s', File::get($file->getPathname()), $matches);
        foreach ($matches[0] as $field) {
            expect($field)->toContain('type="search"');
        }
        $fields += $found;
    }

    expect($fields)->toBeGreaterThanOrEqual(12);
});

it('stands the short word in only where the whole hint does not fit', function () {
    $script = File::get(public_path('assets/js/shell.js'));

    // The whole hint is kept on the field and the field is measured: no width is chosen in advance,
    // so a language with a longer hint, or a field that lost room to a control beside it, is read
    // as it is.
    expect($script)->toContain('function fitSearchHint(input)')
        ->toContain("input.getAttribute('data-full-placeholder') || input.getAttribute('placeholder')")
        ->toContain("html.getAttribute('data-rd-search-short')")
        ->toContain('context.measureText(full).width > room ? short : full')
        // Asked again when a re-render brings the placeholder anew, when a dialog opens, when the
        // width changes and when the face of the page has loaded.
        ->and(substr_count($script, 'fitSearchHints();'))->toBe(4)
        ->and($script)->toContain('document.fonts.ready.then(fitSearchHints)');
});
