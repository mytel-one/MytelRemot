<?php

use App\Console\Commands\LangCheck;
use App\Models\User;
use Illuminate\Support\Arr;

/*
 * The drift rules of php artisan lang:check (ADR-005): English and Persian
 * are complete, the other languages keep what they had and are only reported
 * for newer keys.
 */

/** @return array<string, string> "file.key" => text, for every file of a language */
function langRulesCatalog(string $locale): array
{
    $all = [];
    foreach (glob(lang_path("$locale/*.php")) ?: [] as $path) {
        foreach (Arr::dot((array) require $path) as $key => $text) {
            if (is_string($text)) {
                $all[basename($path, '.php').'.'.$key] = $text;
            }
        }
    }

    return $all;
}

it('treats English and Persian as the complete languages', function () {
    expect(LangCheck::REQUIRED)->toBe(['en', 'fa'])
        ->and(LangCheck::optionalLocales())->not->toContain('en', 'fa')
        ->and(LangCheck::optionalLocales())->toHaveCount(count(User::LOCALES) - count(LangCheck::REQUIRED))
        ->toContain('de', 'tr', 'zh_CN');
});

it('fails on any drift between English and a required language', function () {
    $english = ['common.count' => ':count device|:count devices', 'common.greet' => 'Hello :name', 'common.name' => 'Name'];
    $persian = ['common.count' => ':count دستگاه', 'common.greet' => 'سلام', 'common.extra' => 'اضافی'];

    expect(LangCheck::diff('fa', $english, $persian, true, []))->toBe([
        'problems' => [
            '[fa] missing: common.name',
            '[fa] not in en: common.extra',
            '[fa] needs 2 plural form(s): common.count',
            '[fa] placeholders differ: common.greet',
        ],
        'untranslated' => [],
    ]);
});

it('fails a required language on a missing key even when it is not in the baseline', function () {
    expect(LangCheck::diff('fa', ['new.key' => 'New'], [], true, [])['problems'])->toBe(['[fa] missing: new.key']);
});

it('only reports a newer key for an optional language', function () {
    $english = ['common.name' => 'Name', 'mytel.organization' => 'Organization'];
    $baseline = ['common.name' => true];

    expect(LangCheck::diff('de', $english, [], false, $baseline))->toBe([
        'problems' => ['[de] missing: common.name'],
        'untranslated' => ['mytel.organization'],
    ]);
    expect(LangCheck::diff('de', $english, ['common.name' => 'Name'], false, $baseline))->toBe([
        'problems' => [],
        'untranslated' => ['mytel.organization'],
    ]);
    // Nothing recorded yet: nothing to lose, so a bare language only gets the report.
    expect(LangCheck::diff('de', $english, [], false, [])['problems'])->toBe([]);
});

it('still fails an optional language that breaks a key it has', function () {
    $english = ['common.count' => ':count device|:count devices', 'common.greet' => 'Hello :name'];
    $broken = ['common.count' => ':count Gerät|:count Geräte', 'common.greet' => 'Hallo', 'common.gone' => 'Weg'];
    $baseline = ['common.count' => true, 'common.greet' => true];

    // A key English retired is ignored in an optional language: nothing looks it up.
    expect(LangCheck::diff('de', $english, $broken, false, $baseline)['problems'])->toBe([
        '[de] placeholders differ: common.greet',
    ]);
    expect(LangCheck::diff('fa', $english, ['common.count' => ':count Gerät|:count Geräte', 'common.greet' => 'Hallo :name', 'common.gone' => 'Weg'], true, [])['problems'])
        ->toBe(['[fa] not in en: common.gone']);
});

it('keeps the three Slavic plural forms an optional language needs', function () {
    $english = ['common.count_devices' => ':count device|:count devices'];
    $ukrainian = ['common.count_devices' => ':count пристрій|:count пристрої|:count пристроїв'];

    expect(LangCheck::diff('uk', $english, ['common.count_devices' => ':count пристрій'], false, ['common.count_devices' => true])['problems'])
        ->toBe(['[uk] needs 3 plural form(s): common.count_devices'])
        ->and(LangCheck::diff('uk', $english, $ukrainian, false, ['common.count_devices' => true])['problems'])->toBe([]);
});

it('finds the repository catalogs in order', function () {
    expect(LangCheck::REQUIRED)->toBe(array_values(array_intersect(LangCheck::REQUIRED, array_keys(User::LOCALES))));

    $this->artisan('lang:check')
        ->expectsOutputToContain(count(langRulesCatalog('en')).' keys, '.count(User::LOCALES).' languages, no drift.')
        ->assertSuccessful();

    // The required languages mirror English exactly. An optional language may fall
    // back to English for keys that are newer than its recorded baseline only.
    expect(array_diff_key(langRulesCatalog('en'), langRulesCatalog('fa')))->toBe([])
        ->and(array_diff_key(langRulesCatalog('fa'), langRulesCatalog('en')))->toBe([]);
});

it('re-records the optional-language baseline without changing it', function () {
    $path = lang_path(LangCheck::BASELINE);
    $before = (string) file_get_contents($path);
    expect($before)->not->toBe('');

    // The baseline holds the English keys every optional language carries today.
    $kept = langRulesCatalog('en');
    foreach (LangCheck::optionalLocales() as $locale) {
        $kept = array_intersect_key($kept, langRulesCatalog($locale));
    }

    try {
        $this->artisan('lang:check', ['--accept-optional' => true])
            ->expectsOutputToContain(count($kept).' keys recorded for '.count(LangCheck::optionalLocales()).' optional languages.')
            ->assertSuccessful();
        $after = (string) file_get_contents($path);
    } finally {
        file_put_contents($path, $before);
    }

    expect($after)->toBe($before);
});
