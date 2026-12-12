<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;

/**
 * How the console language writes numbers and dates.
 *
 * Two families of methods, each taking the locale to use and otherwise the
 * console's own (app()->getLocale()):
 *
 *   Numbers   number(), percent(), fileSize(), unit(), digits() and latinDigits();
 *             localizeReplacements() is what the two translators call
 *             (LocaleTranslator, LocaleCarbonTranslator), and numberFormat()
 *             hands the same format to a script in the page.
 *   Dates     date() and dateTime() write a day and a day with its time in
 *             figures, dateWords(), dayMonth() and format() in words, title()
 *             carries the ISO text for a tooltip, and parseJalaliDate() reads
 *             a typed day.
 *
 * Only Persian does anything: it writes its digits (U+06F0 to U+06F9) with
 * U+066C between thousands and U+066B before decimals, and counts its days in
 * the Jalali calendar (Jalali). Every other language gets from each method
 * exactly the text it always got, so any view can call them.
 *
 * ext-intl is in the PHP image, but its ICU data has no Persian: measured,
 * NumberFormatter('fa') returns "12,345.5" and IntlDateFormatter for a Persian
 * calendar returns a Gregorian date. That is why both conversions are plain
 * PHP here.
 *
 * Identifiers never pass through number(): a RustDesk device id, an IP address,
 * a port, a version, a token or a code keeps its Latin digits, and a view shows
 * it through identifier(): an island of its own direction in Persian, the bare
 * text in every other language.
 *
 * Storage, URLs and exports (CSV) stay Gregorian and Latin in every language;
 * nothing in this class is called on the way to them.
 */
final class Locale
{
    /** Locales whose text runs right to left. */
    public const RTL = ['fa', 'ar', 'he', 'ur'];

    /** The one language that writes numbers and dates its own way. */
    private const PERSIAN = ['fa'];

    private const LATIN_DIGITS = '0123456789';

    private const PERSIAN_DIGITS = "\u{06F0}\u{06F1}\u{06F2}\u{06F3}\u{06F4}\u{06F5}\u{06F6}\u{06F7}\u{06F8}\u{06F9}";

    /** What an Arabic keyboard types; read as the same digits. */
    private const ARABIC_DIGITS = "\u{0660}\u{0661}\u{0662}\u{0663}\u{0664}\u{0665}\u{0666}\u{0667}\u{0668}\u{0669}";

    /** U+066C between thousands, U+066B before decimals, U+066A after a share. */
    private const THOUSANDS = "\u{066C}";

    private const DECIMAL = "\u{066B}";

    private const PERCENT = "\u{066A}";

    /** The units of storage and of frequency, written out: two Latin letters ("MB")
     *  in a Persian line read as a foreign word. */
    private const PERSIAN_UNITS = [
        'B' => 'بایت', 'KB' => 'کیلوبایت', 'MB' => 'مگابایت', 'GB' => 'گیگابایت', 'TB' => 'ترابایت',
        'MHz' => 'مگاهرتز', 'GHz' => 'گیگاهرتز',
    ];

    /**
     * The replacement names of a translation line that hold a number to be
     * read: counts, ordinals, ranks, sizes and durations ("11 devices", "page 3
     * of 12", "expires in 60 minutes", "up to 100 MB").
     *
     * Only these are localized by localizeReplacements(). A name that holds an
     * identifier or a code (id, version, code, port, ip, status, peer, date,
     * type) keeps its digits exactly as passed, and a value is only touched
     * when it is numeric. Add a name here when a new line is written around a
     * new count.
     */
    private const NUMBER_REPLACEMENTS = [
        'count', 'total', 'from', 'to', 'n', 'max', 'min', 'limit', 'size', 'value', 'pct',
        'days', 'hours', 'minutes', 'seconds', 'ms', 'mb', 'daily', 'weekly', 'monthly', 'single',
        'rows', 'tables', 'files', 'keys', 'digits', 'year', 'unchanged',
    ];

    public static function isRtl(?string $locale): bool
    {
        return $locale !== null && in_array(self::base($locale), self::RTL, true);
    }

    /** The HTML direction attribute value for a locale. */
    public static function direction(?string $locale): string
    {
        return self::isRtl($locale) ? 'rtl' : 'ltr';
    }

    /** Whether the language writes numbers in Persian digits and dates in the Jalali calendar. */
    public static function isPersian(?string $locale = null): bool
    {
        return in_array(self::base($locale ?? app()->getLocale()), self::PERSIAN, true);
    }

    // ---- Numbers -----------------------------------------------------------

    /**
     * A number to be read. Persian groups the thousands and keeps a decimal
     * only when the value has one: 12345 gets the mark every three digits, 1.5
     * keeps its half, 32.0 has none. Other languages get PHP's own text for
     * the value, which is what the views always printed. Nothing (a count that
     * was not loaded) is written as nothing, as a view always echoed it.
     */
    public static function number(int|float|null $value, ?string $locale = null): string
    {
        if ($value === null) {
            return '';
        }

        if (! self::isPersian($locale)) {
            return (string) $value;
        }

        // An integer is written as it is (sprintf would lose digits past 2^53);
        // a float keeps its decimals up to the last one that is not zero.
        $text = is_int($value) ? (string) $value : rtrim(rtrim(sprintf('%.14F', $value), '0'), '.');
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');

        return self::digits(
            preg_replace('/\B(?=(\d{3})+(?!\d))/', self::THOUSANDS, $whole).($fraction === '' ? '' : self::DECIMAL.$fraction),
            $locale
        );
    }

    /** A share in percent, the way a table cell writes it: "32%". In a sentence the word stays with the translation. */
    public static function percent(int|float $value, ?string $locale = null): string
    {
        return self::number($value, $locale).(self::isPersian($locale) ? self::PERCENT : '%');
    }

    /** A year in a line of text is written without the mark of the thousands: ۲۰۲۶, never ۲٬۰۲۶. */
    public static function year(int $year, ?string $locale = null): string
    {
        return self::isPersian($locale) ? self::digits((string) $year, $locale) : (string) $year;
    }

    /** The text with Latin digits written in Persian ones. Other languages: unchanged. */
    public static function digits(string $text, ?string $locale = null): string
    {
        return self::isPersian($locale) ? strtr($text, self::digitMap(self::LATIN_DIGITS, self::PERSIAN_DIGITS)) : $text;
    }

    /** The text with Persian and Arabic-Indic digits written in Latin ones: what a parser reads. */
    public static function latinDigits(string $text): string
    {
        return strtr($text, self::digitMap(self::ARABIC_DIGITS, self::LATIN_DIGITS) + self::digitMap(self::PERSIAN_DIGITS, self::LATIN_DIGITS));
    }

    /**
     * A value in Latin letters or digits that must keep its order inside a
     * right-to-left line: a device id, an IP address, a port, a version, a
     * token, an e-mail address, a URL. Persian writes it in <bdi
     * class="mytel-id">, an island that takes the direction of its own content;
     * every other language gets the escaped text alone, exactly as Blade echoes
     * it, so the markup of those languages does not change.
     */
    public static function identifier(mixed $value, ?string $locale = null): HtmlString
    {
        $text = e($value);

        return new HtmlString(self::isPersian($locale) ? '<bdi class="mytel-id">'.$text.'</bdi>' : $text);
    }

    /** A file size as Laravel's Number::fileSize() writes it ("24.6 MB"), with Persian digits in Persian and the unit as a Persian word. */
    public static function fileSize(int|float $bytes, ?int $maxPrecision = null, ?string $locale = null): string
    {
        $text = Number::fileSize($bytes, maxPrecision: $maxPrecision);

        if (! self::isPersian($locale)) {
            return $text;
        }

        // ICU has no Persian, so Laravel's text is the English one: write its number again.
        [$value, $unit] = array_pad(explode(' ', $text, 2), 2, '');

        return self::digits(str_replace('.', self::DECIMAL, $value), $locale).(self::unit($unit, $locale) === '' ? '' : ' '.self::unit($unit, $locale));
    }

    /** A unit after a number ("MB", "GB", "GHz"): the Persian word for it in Persian, the unit as it is in every other language. */
    public static function unit(string $unit, ?string $locale = null): string
    {
        return self::isPersian($locale) ? (self::PERSIAN_UNITS[$unit] ?? $unit) : $unit;
    }

    /**
     * The number format for a script that has to write numbers itself (chart
     * ticks and tooltips): digits, thousands and decimal. null where numbers are
     * not localized and the script should write them as they are.
     *
     * @return array{digits: string, thousands: string, decimal: string}|null
     */
    public static function numberFormat(?string $locale = null): ?array
    {
        return self::isPersian($locale)
            ? ['digits' => self::PERSIAN_DIGITS, 'thousands' => self::THOUSANDS, 'decimal' => self::DECIMAL]
            : null;
    }

    /**
     * The replacement array of a translation line, with its numbers localized
     * for the locale (null: the console's). See NUMBER_REPLACEMENTS for which
     * names are meant: "id" and "version" come back exactly as passed.
     *
     * @param  array<string, mixed>  $replace
     * @return array<string, mixed>
     */
    public static function localizeReplacements(array $replace, ?string $locale = null): array
    {
        if (! self::isPersian($locale)) {
            return $replace;
        }

        foreach ($replace as $name => $value) {
            if (is_int($value) || is_float($value)) {
                $number = $value;
            } elseif (is_string($value) && is_numeric($value)) {
                $number = (float) $value;
            } else {
                continue;
            }

            if (in_array(ltrim((string) $name, ':'), self::NUMBER_REPLACEMENTS, true)) {
                $replace[$name] = self::number($number, $locale);
            }
        }

        return $replace;
    }

    // ---- Dates -------------------------------------------------------------

    /** A day: "2026-12-10", in Persian "1405/09/19" with Persian digits. */
    public static function date(DateTimeInterface $date, ?string $locale = null): string
    {
        $jalali = self::jalali($date, $locale);

        return $jalali === null
            ? $date->format('Y-m-d')
            : self::digits(sprintf('%04d/%02d/%02d', $jalali['jy'], $jalali['jm'], $jalali['jd']), $locale);
    }

    /** A day with its time, on the 24-hour clock: "2026-12-10 14:30". */
    public static function dateTime(DateTimeInterface $date, ?string $locale = null): string
    {
        return self::date($date, $locale).' '.self::digits($date->format('H:i'), $locale);
    }

    /** A day in words, as the language names its months: "December 10, 2026", in Persian the 5th of Mordad 1405. */
    public static function dateWords(DateTimeInterface $date, ?string $locale = null): string
    {
        $jalali = self::jalali($date, $locale);

        if ($jalali === null) {
            return Carbon::instance(clone $date)->locale($locale ?? app()->getLocale())->isoFormat('LL');
        }

        return __('calendar.date_words', [
            'day' => self::digits((string) $jalali['jd'], $locale),
            'month' => self::monthName($jalali['jm'], $locale),
            'year' => self::digits((string) $jalali['jy'], $locale),
        ], $locale);
    }

    /** A day with its month and no year, short enough for a chart axis: "Dec 10", in Persian "19 Azar". */
    public static function dayMonth(DateTimeInterface $date, ?string $locale = null): string
    {
        $jalali = self::jalali($date, $locale);

        return $jalali === null
            ? $date->format('M j')
            : __('calendar.day_month', ['day' => self::digits((string) $jalali['jd'], $locale), 'month' => self::monthName($jalali['jm'], $locale)], $locale);
    }

    /**
     * A moment in words. Persian writes the Jalali day, and the 24-hour time
     * when the format has one; every other language gets the moment in the
     * format the view always used, unchanged.
     */
    public static function format(DateTimeInterface $date, string $format, ?string $locale = null): string
    {
        if (self::jalali($date, $locale) === null) {
            return $date->format($format);
        }

        $words = self::dateWords($date, $locale);

        // A time of day in the format (g:i A, H:i:s T) is one in Persian too.
        return preg_match('/[aABgGhHisOPpTUZcruv]/', preg_replace('/\\\\./', '', $format)) === 1
            ? __('calendar.day_date_time', ['date' => $words, 'time' => self::digits($date->format('H:i'), $locale)], $locale)
            : $words;
    }

    /**
     * A moment for a title attribute: its ISO 8601 text, as before, with the
     * Jalali day and time in front of it in Persian. No moment: nothing.
     */
    public static function title(?DateTimeInterface $date, ?string $locale = null): string
    {
        if ($date === null) {
            return '';
        }

        // A Carbon writes itself as "Y-m-d H:i:s", as the views always showed it; a plain date does not write itself.
        $iso = $date instanceof \Stringable ? (string) $date : $date->format('Y-m-d H:i:s');

        return self::jalali($date, $locale) === null ? $iso : self::dateTime($date, $locale).' · '.$iso;
    }

    /**
     * The Gregorian "Y-m-d" of a Jalali date typed as "YYYY/MM/DD" (a "-" also
     * separates), in Persian, Arabic-Indic or Latin digits. null when it is not
     * a real Jalali date: 1405/12/31 is not one, since 1405 is not a leap year.
     */
    public static function parseJalaliDate(string $text): ?string
    {
        if (preg_match('/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/D', trim(self::latinDigits($text)), $parts) !== 1) {
            return null;
        }

        $gregorian = Jalali::toGregorian((int) $parts[1], (int) $parts[2], (int) $parts[3]);

        return $gregorian === null ? null : sprintf('%04d-%02d-%02d', $gregorian['gy'], $gregorian['gm'], $gregorian['gd']);
    }

    /**
     * The moment as a Jalali date, for Persian; null for every other language,
     * and for a moment that is outside the conversion table.
     *
     * @return array{jy: int, jm: int, jd: int}|null
     */
    private static function jalali(DateTimeInterface $date, ?string $locale): ?array
    {
        return self::isPersian($locale)
            ? Jalali::fromGregorian((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j'))
            : null;
    }

    /** "fa_IR" and "fa-IR" behave like "fa". */
    private static function base(string $locale): string
    {
        $parts = preg_split('/[-_]/', $locale, 2);

        return strtolower($parts[0] ?? $locale);
    }

    /** The name of a Jalali month (1 to 12): Farvardin is the first. */
    private static function monthName(int $month, ?string $locale = null): string
    {
        return (string) __('calendar.month_'.$month, [], $locale);
    }

    /** @return array<string, string> each character of the first alphabet, as the one at its place in the second */
    private static function digitMap(string $from, string $to): array
    {
        return array_combine(mb_str_split($from), mb_str_split($to));
    }
}
