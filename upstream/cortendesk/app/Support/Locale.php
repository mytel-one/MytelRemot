<?php

namespace App\Support;

final class Locale
{
    /** Locales whose text runs right to left. */
    public const RTL = ['fa', 'ar', 'he', 'ur'];

    public static function isRtl(?string $locale): bool
    {
        return $locale !== null && in_array(self::base($locale), self::RTL, true);
    }

    /** The HTML direction attribute value for a locale. */
    public static function direction(?string $locale): string
    {
        return self::isRtl($locale) ? 'rtl' : 'ltr';
    }

    /** "fa_IR" and "fa-IR" behave like "fa". */
    private static function base(string $locale): string
    {
        $parts = preg_split('/[-_]/', $locale, 2);

        return strtolower($parts[0] ?? $locale);
    }
}
