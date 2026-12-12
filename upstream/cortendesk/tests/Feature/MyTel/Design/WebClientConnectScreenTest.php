<?php

use Illuminate\Support\Arr;

/*
 * The connect screen of the browser client as the page ships it (design audit
 * 2026-12-12: E-9, E-11, M3-16, M3-17). The client loads on a page of its own
 * and takes nothing from the sheets of the console at run time, so what it has
 * to share with the console is written out in its own stylesheet and in the
 * catalogs: a test keeps each the same.
 */

/** The client's stylesheet as the page loads it: built from webclient/src/ui/app.css. */
function mytelWebClientSheet(): string
{
    return file_get_contents(public_path('rdclient/app.css'));
}

/** A custom property as the tokens of the console declare it. */
function mytelConsoleToken(string $name): string
{
    preg_match('/'.preg_quote($name, '/').':\s*([^;]+);/', file_get_contents(public_path('assets/css/mytel-tokens.css')), $match);

    return trim($match[1] ?? '');
}

it('sets the product name of the browser client in the face and at the weight of the lock-up of the console', function () {
    // The console sets its lock-up with --mytel-font-head and --mytel-weight-bold (.mytel-brand-word).
    // The page of the client does not load the tokens, so the stylesheet of the client names the stack
    // itself. Until it did, the name fell to the face of the operating system: not the shape the
    // console shows, and another one on every device.
    $plain = fn (string $value) => strtolower(preg_replace('/["\'\s]/', '', $value));

    preg_match('/\.rd-wordmark\s*,\s*\.rd-tb-name\s*\{([^}]*)\}/', mytelWebClientSheet(), $rule);

    expect($rule[1] ?? '')->not->toBe('')
        ->and($plain($rule[1]))->toBe('font-family:'.$plain(mytelConsoleToken('--mytel-font-head')).';font-weight:'.mytelConsoleToken('--mytel-weight-bold'));
});

it('calls the browser client by one name in the menu, the tab title and on its card', function () {
    // The line under the wordmark is read in the language of the page, as the menu and the tab
    // title are; English said "Web Client" there and "Web-Based Client" on the card. In every
    // catalog the card now carries the name the menu uses in that catalog.
    foreach (array_map('basename', glob(lang_path('*'), GLOB_ONLYDIR) ?: []) as $locale) {
        expect(trans('webclient.overlay_title', [], $locale))->toBe(trans('common.web_client', [], $locale), $locale);
    }
});

it('names both fields of the connect card in the language of the page', function () {
    // A placeholder is gone as soon as something is typed, so each field is named by a caption of its own.
    expect(trans('webclient.device_id', [], 'en'))->toBe('Device ID')
        ->and(trans('webclient.password', [], 'en'))->toBe('Password')
        ->and(trans('webclient.device_id', [], 'fa'))->toBe('شناسه‌ی دستگاه')
        ->and(trans('webclient.password', [], 'fa'))->toBe('گذرواژه');

    // The English fallback bundled into the client carries the same names.
    $names = ['device_id', 'password', 'enter_device_id', 'enter_password'];
    $english = json_decode((string) file_get_contents(base_path('webclient/src/i18n-en.json')), true);

    expect(Arr::only($english, $names))->toBe(Arr::only(require lang_path('en/webclient.php'), $names));
});
