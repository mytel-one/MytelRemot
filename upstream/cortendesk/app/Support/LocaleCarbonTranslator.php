<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Carbon\CarbonPeriod;
use Carbon\Translator;
use Illuminate\Support\Carbon as IlluminateCarbon;

/**
 * Carbon's translator with Persian digits for the counts of its own lines,
 * which is how diffForHumans() and CarbonInterval::forHumans() write their
 * durations in Persian. Carbon does not go through the translator of Laravel
 * (LocaleTranslator); it keeps one of its own.
 *
 * The installed object is shared by Carbon, CarbonImmutable, CarbonInterval,
 * CarbonPeriod and Illuminate\Support\Carbon, as their default translator was,
 * so Carbon::setLocale() reaches all of them as before.
 */
final class LocaleCarbonTranslator extends Translator
{
    public static function install(): void
    {
        $shared = null;

        foreach ([Carbon::class, CarbonImmutable::class, CarbonInterval::class, CarbonPeriod::class, IlluminateCarbon::class] as $class) {
            $current = $class::getTranslator();

            if ($current instanceof self) {
                continue;
            }

            // State that survives: the locale Carbon was last set to, and its fallbacks.
            $shared ??= new self($current->getLocale());
            $shared->setFallbackLocales($current->getFallbackLocales());

            $class::setTranslator($shared);
        }
    }

    public function trans(?string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
    {
        // Carbon passes a count twice: as ":count", which the line shows, and
        // as "%count%", which selects a plural form. Only the shown one is
        // localized; the one that selects must stay a number.
        return parent::trans($id, Locale::localizeReplacements($parameters, $locale ?? $this->getLocale()), $domain, $locale);
    }
}
