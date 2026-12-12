<?php

namespace App\Support;

/**
 * The name of the product as a page shows it: the name of the configuration,
 * or the Persian name of the configuration on a Persian page when one is set.
 * A file name, the issuer of a one-time code and an address keep the Latin
 * name: they are not read on a page. See ProductNameLoader for the :product
 * placeholder of the translations.
 */
final class ProductName
{
    public static function for(?string $locale = null): string
    {
        $persian = trim((string) config('brand.name_fa'));

        if ($persian !== '' && Locale::isPersian($locale)) {
            return $persian;
        }

        return trim((string) config('brand.name'));
    }
}
