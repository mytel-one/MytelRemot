<?php

namespace App\Support;

use Illuminate\Translation\Translator;

/**
 * The translator of the console with Persian digits in the number placeholders
 * of a line: what __(), trans_choice() and the validator use.
 *
 * Locale::localizeReplacements() does the work, before the line is filled:
 * only the count-like names are touched (count, total, min, max, days...), and
 * "11 devices" comes out with Persian digits while an id or a version replaced
 * into a line keeps its own. Nothing changes for any other language.
 *
 * AppServiceProvider installs it in place of the framework's translator.
 * Carbon keeps a translator of its own for diffForHumans(); that one is
 * LocaleCarbonTranslator.
 */
final class LocaleTranslator extends Translator
{
    /** The same translator, reading the numbers of its lines, with what the given one has. */
    public static function wrap(Translator $translator): self
    {
        if ($translator instanceof self) {
            return $translator;
        }

        $wrapped = new self($translator->getLoader(), $translator->getLocale());
        $wrapped->setFallback($translator->getFallback());

        return $wrapped;
    }

    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        return parent::get(
            $key, Locale::localizeReplacements($replace, $locale ?? $this->getLocale()), $locale, $fallback
        );
    }

    public function choice($key, $number, array $replace = [], $locale = null)
    {
        // The parent adds count to the replacements itself, after this point;
        // it has to be in place before, so that it is localized too.
        $replace['count'] ??= is_countable($number) ? count($number) : $number;

        return parent::choice(
            $key, $number, Locale::localizeReplacements($replace, $locale ?? $this->getLocale()), $locale
        );
    }
}
