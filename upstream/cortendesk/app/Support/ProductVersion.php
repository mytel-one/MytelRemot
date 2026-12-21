<?php

namespace App\Support;

/**
 * The version of the product as the pages of the console name it.
 *
 * An installation names it (brand.version): the installer writes it. The
 * product image also hands it to the console as the version of the tree
 * (cortendesk.api_version), so that an installation is the same whichever of
 * the two a page reads. This class reads the product's own first, so that the
 * About box, the foot of the sidebar, the settings and the browser client
 * never name the version of the console the product derives from where the
 * installation names its own: that number belongs to another project and has
 * no release here to link to. Where nobody names a version (a development
 * checkout) the console's own number is shown, as before.
 *
 * See ProductName for the name. UpdateChecker compares versions and keeps
 * reading the console's own number, which is the product's in an installation.
 */
final class ProductVersion
{
    /** The version the installation names, or an empty string where it names none. */
    public static function named(): string
    {
        return trim((string) config('brand.version'));
    }

    /** The version the pages show: the one the installation names, else the console's own. */
    public static function current(): string
    {
        return self::named() ?: trim((string) config('cortendesk.api_version'));
    }

    /**
     * The date of the version the pages show, or null. The date the tree carries (RELEASED)
     * is the date of the console's own last release: it belongs under that number and under
     * no other. An installation that names a product version names its date too, or none
     * (the entry point of the image does so); where only the product version reached this
     * process and the console still reports its own number, the date is the console's and
     * is not shown under the product's.
     */
    public static function releasedAt(): ?string
    {
        $date = trim((string) config('cortendesk.released_at'));
        if ($date === '') {
            return null;
        }

        $named = self::named();

        return $named === '' || $named === trim((string) config('cortendesk.api_version')) ? $date : null;
    }
}
