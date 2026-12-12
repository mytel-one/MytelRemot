<?php

/*
 * Locale's numbers and the days it reads and writes in figures, each in
 * Persian and in a language that does not localize (which must get back the
 * text the views always printed). Nothing here needs the application: every
 * method takes the locale. The ones that go through a translation line
 * (dateWords(), dayMonth(), format()) and the translators are in
 * tests/Feature/MyTel/Localization/PersianDigitsTest.php.
 */

use App\Support\Locale;
use Illuminate\Support\Number;

it('writes the numbers of Persian with its digits, the thousands mark and the decimal sign', function (int|float $value, string $persian) {
    expect(Locale::number($value, 'fa'))->toBe($persian);
})->with([
    [0, '۰'],
    [7, '۷'],
    [11, '۱۱'],
    [999, '۹۹۹'],
    [1000, '۱٬۰۰۰'],
    [1234, '۱٬۲۳۴'],
    [1234567, '۱٬۲۳۴٬۵۶۷'],
    [32.0, '۳۲'],
    [1.5, '۱٫۵'],
    [0.25, '۰٫۲۵'],
    [1234.5, '۱٬۲۳۴٫۵'],
    [-7, '-۷'],
    // Past 2^53 a float could not carry it.
    [9007199254740993, '۹٬۰۰۷٬۱۹۹٬۲۵۴٬۷۴۰٬۹۹۳'],
]);

it('writes a number of another language as PHP always wrote it', function (int|float $value) {
    // Arabic and Hebrew run right to left, and still write Latin digits.
    foreach (['en', 'de', 'nl', 'zh_CN', 'ar', 'he'] as $locale) {
        expect(Locale::number($value, $locale))->toBe((string) $value);
    }
})->with([[11], [1234567], [1.5], [32.0], [-7]]);

it('knows the one language that writes its own numbers', function () {
    expect(Locale::isPersian('fa'))->toBeTrue()
        ->and(Locale::isPersian('fa_IR'))->toBeTrue()
        ->and(Locale::isPersian('FA'))->toBeTrue()
        ->and(Locale::isPersian('en'))->toBeFalse()
        ->and(Locale::isPersian('ar'))->toBeFalse()
        // Arabic and Hebrew run right to left, and still write Latin digits.
        ->and(Locale::isRtl('ar'))->toBeTrue()
        ->and(Locale::isRtl('he'))->toBeTrue()
        ->and(Locale::isRtl('en'))->toBeFalse();
});

it('writes nothing for a count that is not there, as a view always echoed it', function () {
    expect(Locale::number(null, 'fa'))->toBe('')
        ->and(Locale::number(null, 'en'))->toBe('');
});

it('writes a share with the Persian percent sign', function () {
    expect(Locale::percent(32, 'fa'))->toBe('۳۲٪')
        ->and(Locale::percent(32, 'en'))->toBe('32%')
        ->and(Locale::percent(32.5, 'fa'))->toBe('۳۲٫۵٪');
});

it('sets a Latin identifier apart in Persian and echoes it as it is everywhere else', function () {
    // What Blade itself prints for the value: the markup of the other languages does not change.
    $address = '203.0.113.10';

    expect(Locale::identifier('185473209', 'fa')->toHtml())->toBe('<bdi class="mytel-id">185473209</bdi>')
        ->and(Locale::identifier(910000001, 'fa')->toHtml())->toBe('<bdi class="mytel-id">910000001</bdi>')
        // Escaped as Blade escapes it.
        ->and(Locale::identifier('<script>', 'fa')->toHtml())->toBe('<bdi class="mytel-id">&lt;script&gt;</bdi>')
        ->and(Locale::identifier($address, 'fa')->toHtml())->toBe('<bdi class="mytel-id">203.0.113.10</bdi>');

    foreach (['en', 'de', 'tr', 'zh_CN', 'ar'] as $locale) {
        expect(Locale::identifier($address, $locale)->toHtml())->toBe(e($address))
            ->and(Locale::identifier('<a&b>', $locale)->toHtml())->toBe(e('<a&b>'))
            ->and(Locale::identifier(null, $locale)->toHtml())->toBe('');
    }
});

it('changes the digits of a text, both ways', function () {
    expect(Locale::digits('1405/09/19', 'fa'))->toBe('۱۴۰۵/۰۹/۱۹')
        ->and(Locale::digits('1405/09/19', 'en'))->toBe('1405/09/19')
        // Persian, Arabic-Indic and a mix of them read as the same digits.
        ->and(Locale::latinDigits('۱۴۰۵/۰۹/۱۹'))->toBe('1405/09/19')
        ->and(Locale::latinDigits('١٤٠٥/٠٩/١٩'))->toBe('1405/09/19')
        ->and(Locale::latinDigits('۱۴٠۵/09/۱۹'))->toBe('1405/09/19')
        ->and(Locale::latinDigits('1405/09/19'))->toBe('1405/09/19');
});

it('writes a file size with Persian digits and the unit as a word', function () {
    expect(Locale::fileSize(25786163, 1, 'fa'))->toBe('۲۴٫۶ مگابایت')
        ->and(Locale::fileSize(25786163, 1, 'en'))->toBe('24.6 MB')
        ->and(Locale::fileSize(25786163, 1, 'en'))->toBe(Number::fileSize(25786163, maxPrecision: 1))
        ->and(Locale::fileSize(512, locale: 'fa'))->toBe('۵۱۲ بایت')
        ->and(Locale::fileSize(2048, locale: 'fa'))->toBe('۲ کیلوبایت')
        ->and(Locale::fileSize(3 * 1024 ** 4, 1, 'fa'))->toBe('۳ ترابایت')
        ->and(Locale::fileSize(1536, 1, 'de'))->toBe('1.5 KB');
});

it('names a unit after a number as a word in Persian only', function () {
    foreach (['B', 'KB', 'MB', 'GB', 'TB', 'GHz', 'MHz'] as $unit) {
        expect(Locale::unit($unit, 'fa'))->not->toBe($unit)
            ->and(Locale::unit($unit, 'en'))->toBe($unit)
            ->and(Locale::unit($unit, 'de'))->toBe($unit);
    }

    // A unit nobody wrote a word for stays as it is.
    expect(Locale::unit('rpm', 'fa'))->toBe('rpm');
});

it('hands the number format to a script in the page, or nothing where numbers are not localized', function () {
    expect(Locale::numberFormat('fa'))->toBe(['digits' => '۰۱۲۳۴۵۶۷۸۹', 'thousands' => '٬', 'decimal' => '٫'])
        ->and(Locale::numberFormat('en'))->toBeNull()
        ->and(Locale::numberFormat('de'))->toBeNull()
        ->and(Locale::numberFormat('ar'))->toBeNull();
});

it('localizes the count-like names of a translation line and leaves every other value as it is', function () {
    $replace = ['count' => 11, 'total' => '1234', ':count' => 7, 'min' => 8.0, 'unchanged' => 3, '%count%' => 7];

    expect(Locale::localizeReplacements($replace, 'fa'))->toBe(
        ['count' => '۱۱', 'total' => '۱٬۲۳۴', ':count' => '۷', 'min' => '۸', 'unchanged' => '۳', '%count%' => 7]
    );
});

it('never touches the identifier or the code in a translation line', function () {
    // A RustDesk id, a version, a sign-in code, a port, an IP and a type code.
    $untouched = [
        'id' => 123456789, 'ids' => '123456789, 987654321', 'version' => '1.4.2', 'code' => '123456',
        'port' => 21115, 'ip' => '192.0.2.10', 'type' => 7, 'build' => 22631, 'name' => 'user12',
        'peer' => '293847102', 'email' => 'user12@example.test',
    ];
    $notNumbers = ['count' => 'selected', 'days' => null, 'value' => true, 'total' => '1,234'];

    expect(Locale::localizeReplacements($untouched, 'fa'))->toBe($untouched)
        ->and(Locale::localizeReplacements($notNumbers, 'fa'))->toBe($notNumbers);
});

it('gives the replacements of another language back untouched', function () {
    $replace = ['count' => 11, 'min' => '08', 'size' => '1.50', 'id' => 123456789];

    expect(Locale::localizeReplacements($replace, 'en'))->toBe($replace)
        ->and(Locale::localizeReplacements($replace, 'de'))->toBe($replace)
        ->and(Locale::localizeReplacements($replace, 'ar'))->toBe($replace);
});

it('reads a Jalali day typed with Persian, Arabic-Indic or Latin digits', function (string $typed, ?string $gregorian) {
    expect(Locale::parseJalaliDate($typed))->toBe($gregorian);
})->with([
    ['۱۴۰۵/۰۹/۱۹', '2026-12-10'],
    ['١٤٠٥/٠٩/١٩', '2026-12-10'],
    ['۱۴۰۵/09/۱۹', '2026-12-10'],
    ['1405/09/19', '2026-12-10'],
    ['1405/9/19', '2026-12-10'],
    [' 1405-9-19 ', '2026-12-10'],
    // The 30th of Esfand exists in a leap year only.
    ['۱۴۰۳/۱۲/۳۰', '2025-03-20'],
    ['۱۴۰۸/۱۲/۳۰', '2030-03-20'],
]);

it('refuses a day that does not exist, and anything that is not a day', function (string $typed) {
    expect(Locale::parseJalaliDate($typed))->toBeNull();
})->with([
    // 1405 is not a leap year: Esfand has 29 days. The table of the calendar ends in 3177.
    '۱۴۰۵/۱۲/۳۰', '۱۴۰۵/۱۲/۳۱', '۱۴۰۴/۱۲/۳۰', '۱۴۰۵/۱۳/۰۱', '۱۴۰۵/۰۰/۱۰', '۱۴۰۵/۰۹/۰۰', '۱۴۰۵/۰۹/۳۲',
    'abc', '', '1405/09/19 10:00', '1405.09.19', '9999/01/01', '١٤٠٥/١٢/٣١', '-61/01/02',
]);

it('writes a day and a day with its time in figures', function () {
    $date = new DateTimeImmutable('2026-12-10 14:30:00', new DateTimeZone('UTC'));

    expect(Locale::date($date, 'fa'))->toBe('۱۴۰۵/۰۹/۱۹')
        ->and(Locale::dateTime($date, 'fa'))->toBe('۱۴۰۵/۰۹/۱۹ ۱۴:۳۰')
        // Midnight and noon are written on the 24-hour clock.
        ->and(Locale::dateTime(new DateTimeImmutable('2026-12-10 00:05', new DateTimeZone('UTC')), 'fa'))->toBe('۱۴۰۵/۰۹/۱۹ ۰۰:۰۵')
        ->and(Locale::dateTime(new DateTimeImmutable('2026-12-10 12:00', new DateTimeZone('UTC')), 'fa'))->toBe('۱۴۰۵/۰۹/۱۹ ۱۲:۰۰')
        ->and(Locale::date($date, 'en'))->toBe('2026-12-10')
        ->and(Locale::dateTime($date, 'en'))->toBe('2026-12-10 14:30')
        ->and(Locale::dateTime($date, 'de'))->toBe('2026-12-10 14:30')
        ->and(Locale::dateTime($date, 'ar'))->toBe('2026-12-10 14:30');
});

it('writes a day in the calendar of its own time zone', function () {
    $tehran = new DateTimeImmutable('2026-12-10 01:00:00', new DateTimeZone('Asia/Tehran'));

    // One in the morning in Tehran is half past nine the evening before in UTC.
    expect(Locale::date($tehran, 'fa'))->toBe('۱۴۰۵/۰۹/۱۹')
        ->and(Locale::date($tehran->setTimezone(new DateTimeZone('UTC')), 'fa'))->toBe('۱۴۰۵/۰۹/۱۸')
        ->and(Locale::dateTime($tehran, 'fa'))->toBe('۱۴۰۵/۰۹/۱۹ ۰۱:۰۰')
        ->and(Locale::dateTime($tehran->setTimezone(new DateTimeZone('UTC')), 'en'))->toBe('2026-12-09 21:30');
});

it('carries a moment for a tooltip: the Jalali day and time in front of its ISO text', function () {
    $date = new DateTimeImmutable('2026-12-10 14:30:45', new DateTimeZone('UTC'));

    expect(Locale::title($date, 'fa'))->toBe('۱۴۰۵/۰۹/۱۹ ۱۴:۳۰ · 2026-12-10 14:30:45')
        ->and(Locale::title($date, 'en'))->toBe('2026-12-10 14:30:45')
        ->and(Locale::title($date, 'de'))->toBe('2026-12-10 14:30:45')
        ->and(Locale::title(null, 'fa'))->toBe('')
        ->and(Locale::title(null, 'en'))->toBe('');
});

it('falls back to the Gregorian day outside the years of the conversion table', function () {
    // The table of the Jalali calendar runs from AD 560 to 3799.
    $before = new DateTimeImmutable('0500-01-01');
    $after = new DateTimeImmutable('3800-06-01');

    expect(Locale::date($before, 'fa'))->toBe('0500-01-01')
        // The day is Gregorian, the time is still written in Persian digits.
        ->and(Locale::dateTime($after, 'fa'))->toBe('3800-06-01 ۰۰:۰۰')
        // A tooltip has only the ISO text when there is no Jalali day to put in front of it.
        ->and(Locale::title($after, 'fa'))->toBe('3800-06-01 00:00:00');
});
