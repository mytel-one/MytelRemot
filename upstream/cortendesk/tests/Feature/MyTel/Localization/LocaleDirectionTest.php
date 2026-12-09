<?php

use App\Support\Locale;

it('derives the text direction from the language', function (?string $locale, string $direction) {
    expect(Locale::direction($locale))->toBe($direction)
        ->and(Locale::isRtl($locale))->toBe($direction === 'rtl');
})->with([
    'Persian' => ['fa', 'rtl'],
    'Persian with a region' => ['fa-IR', 'rtl'],
    'Persian with an underscore region' => ['fa_IR', 'rtl'],
    'Arabic' => ['ar', 'rtl'],
    'Arabic with a region' => ['ar-EG', 'rtl'],
    'Hebrew' => ['he', 'rtl'],
    'Urdu' => ['ur', 'rtl'],
    'English' => ['en', 'ltr'],
    'English with a region' => ['en-US', 'ltr'],
    'German' => ['de', 'ltr'],
    'Ukrainian' => ['uk', 'ltr'],
    'Chinese' => ['zh_CN', 'ltr'],
    'unknown' => ['xx', 'ltr'],
    'none' => [null, 'ltr'],
]);

it('names every language whose text runs right to left', function () {
    expect(Locale::RTL)->toContain('fa');
});
