<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

/**
 * Fails when the translation files drift: a key used in code but missing from
 * English, a required language that lacks a key English has, a placeholder
 * (":name") that one language dropped or renamed, or an English key nothing uses.
 *
 * English and Persian (REQUIRED) are the complete languages: any drift between
 * them fails. Every other language must keep the keys recorded in
 * lang/optional-baseline.php. A key added to English since is only reported
 * for those languages, because Laravel shows the English text for a key a
 * language lacks.
 *
 *   php artisan lang:check
 *   php artisan lang:check --accept-optional   re-record that list
 */
class LangCheck extends Command
{
    protected $signature = 'lang:check {--accept-optional : Record the keys the optional languages have now as the ones they must keep}';

    protected $description = 'Check the lang/ files for missing, mismatched and unused translation keys';

    /** Languages that must translate every English key. */
    public const REQUIRED = ['en', 'fa'];

    /** Under lang/: the keys the other languages had when the list was recorded. */
    public const BASELINE = 'optional-baseline.php';

    private const BASELINE_COMMENT = <<<'TXT'
/*
 * Keys the optional languages had when this list was recorded. English and
 * Persian (LangCheck::REQUIRED) translate everything; every other language
 * must keep at least these. A key that is in English but not here is newer:
 * for those languages lang:check only reports it, because Laravel shows the
 * English text. Re-record after an upstream import, or when the languages
 * change:
 *
 *   php artisan lang:check --accept-optional
 *
 * Generated file: do not edit by hand.
 */
TXT;

    public function handle(): int
    {
        $english = $this->load('en');
        if ($english === []) {
            $this->error('lang/en has no keys.');

            return self::FAILURE;
        }

        $problems = 0;
        $optional = self::optionalLocales();
        if ($this->option('accept-optional')) {
            $this->recordBaseline($english, $optional);
        }
        $baseline = self::loadBaseline();
        if ($optional !== [] && $baseline === []) {
            $this->line('lang/'.self::BASELINE.' is missing or empty: run php artisan lang:check --accept-optional');
            $problems++;
        }
        $untranslated = [];

        // A required language stays checked even if it drops out of the menu.
        foreach (array_unique([...array_keys(User::LOCALES), ...self::REQUIRED]) as $locale) {
            if ($locale === 'en') {
                continue;
            }
            $required = in_array($locale, self::REQUIRED, true);
            if ($required && ! array_key_exists($locale, User::LOCALES)) {
                $this->line("$locale is required but not offered in User::LOCALES");
                $problems++;
            }

            $result = self::diff($locale, $english, $this->load($locale), $required, $baseline);
            foreach ($result['problems'] as $line) {
                $this->line($line);
            }
            $problems += count($result['problems']);
            foreach ($result['untranslated'] as $key) {
                $untranslated[$key][] = $locale;
            }
        }

        $stale = array_keys(array_diff_key($baseline, $english));
        if ($stale !== []) {
            $this->warn('lang/'.self::BASELINE.' lists '.count($stale).' key(s) English no longer has; run php artisan lang:check --accept-optional');
        }

        $json = base_path('webclient/src/i18n-en.json');
        $webEnglish = [];
        foreach ($english as $key => $text) {
            if (str_starts_with($key, 'webclient.')) {
                $webEnglish[substr($key, strlen('webclient.'))] = $text;
            }
        }
        if (is_file($json) && json_decode((string) file_get_contents($json), true) !== $webEnglish) {
            $this->line('webclient/src/i18n-en.json is out of date: run php artisan lang:webclient, then rebuild the web client');
            $problems++;
        }

        $used = $this->usedKeys();
        foreach ($this->webClientKeys() as $key) {
            $used[] = $key;
            if (! isset($english[$key])) {
                $this->line("used by the web client but not defined: $key");
                $problems++;
            }
        }
        foreach ($used as $key) {
            // A literal ending in "_" is a prefix completed at runtime (devices.col_ + column).
            if (! str_ends_with($key, '_') && ! isset($english[$key])) {
                $this->line("used but not defined: $key");
                $problems++;
            }
        }
        foreach (array_keys($english) as $key) {
            if (! in_array($key, $used, true) && ! $this->isDynamic($key)) {
                $this->line("unused: $key");
                $problems++;
            }
        }

        // Not a failure: the English text is shown where a key is missing.
        ksort($untranslated);
        foreach ($untranslated as $key => $locales) {
            $this->line('not translated in '.implode(', ', $locales).": $key");
        }
        if ($untranslated !== []) {
            $this->warn(count($untranslated).' key(s) are shown in English in the optional languages.');
        }

        if ($problems === 0) {
            $this->info(count($english).' keys, '.count(User::LOCALES).' languages, no drift.');

            return self::SUCCESS;
        }

        $this->error("$problems problem(s).");

        return self::FAILURE;
    }

    /**
     * How one language stands against English.
     *
     * @param  array<string, string>  $english  "file.key" => text
     * @param  array<string, string>  $other  the same for that language
     * @param  array<string, true>  $baseline  keys an optional language must keep
     * @return array{problems: list<string>, untranslated: list<string>}
     */
    public static function diff(string $locale, array $english, array $other, bool $required, array $baseline): array
    {
        $problems = [];
        $untranslated = [];
        $forms = self::pluralForms($locale);

        foreach (array_keys(array_diff_key($english, $other)) as $key) {
            if ($required || isset($baseline[$key])) {
                $problems[] = "[$locale] missing: $key";
            } else {
                $untranslated[] = $key;
            }
        }
        // A key an optional language still carries after English retired it is never
        // looked up, so it is harmless there; a required language must mirror English.
        foreach (array_keys(array_diff_key($other, $english)) as $key) {
            if ($required) {
                $problems[] = "[$locale] not in en: $key";
            }
        }
        foreach (array_intersect_key($english, $other) as $key => $text) {
            if (self::placeholders($text) !== self::placeholders($other[$key])) {
                $problems[] = "[$locale] placeholders differ: $key";
            }
            // Every "|" in English separates plural forms; each language
            // needs as many forms as its own plural rule picks from.
            if (str_contains($text, '|') && count(explode('|', $other[$key])) !== $forms) {
                $problems[] = "[$locale] needs $forms plural form(s): $key";
            }
        }

        return ['problems' => $problems, 'untranslated' => $untranslated];
    }

    /** @return list<string> Every offered language that is not required to be complete. */
    public static function optionalLocales(): array
    {
        return array_values(array_diff(array_keys(User::LOCALES), self::REQUIRED));
    }

    /**
     * Keys looked up at runtime rather than written out in code: Laravel's
     * validation messages, Label::get() names (labels.*), the device column
     * headers ('devices.col_'.$column), the diagnostics status badges, the
     * Jalali month names ('calendar.month_'.number) and the web client's
     * strings (webclient.*, looked up from TypeScript).
     */
    private function isDynamic(string $key): bool
    {
        foreach (['validation.', 'labels.', 'devices.col_', 'diagnostics.status_', 'calendar.month_', 'webclient.', 'pagination.'] as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * How many "|" forms a language's plural rule chooses from, matching
     * Laravel's MessageSelector and the web client's pluralIndex().
     */
    public static function pluralForms(string $locale): int
    {
        return match (strtolower(strtok($locale, '_-'))) {
            'zh', 'ja', 'ko', 'tr', 'id', 'vi', 'th' => 1,
            'ru', 'uk', 'be', 'sr', 'hr', 'bs', 'cs', 'sk', 'pl' => 3,
            default => 2,
        };
    }

    /** @return array<string, string> "file.key" => text, for one locale. */
    private function load(string $locale): array
    {
        $out = [];
        foreach (glob(lang_path($locale.'/*.php')) ?: [] as $file) {
            $ns = basename($file, '.php');
            foreach (Arr::dot((array) require $file) as $key => $text) {
                // Arr::dot() keeps empty arrays (validation.custom) as leaves.
                if (is_string($text)) {
                    $out["$ns.$key"] = $text;
                }
            }
        }

        return $out;
    }

    /** @return array<string, true> */
    private static function loadBaseline(): array
    {
        $path = lang_path(self::BASELINE);
        $flat = [];
        foreach (is_file($path) ? (array) require $path : [] as $group => $names) {
            foreach ((array) $names as $name) {
                $flat["$group.$name"] = true;
            }
        }

        return $flat;
    }

    /**
     * Writes the keys that English and every optional language all have now.
     * A key only some of them lack is left out on purpose, so it is not a
     * failure from here on.
     *
     * @param  array<string, string>  $english
     * @param  list<string>  $optional
     */
    private function recordBaseline(array $english, array $optional): void
    {
        $kept = $english;
        foreach ($optional as $locale) {
            $kept = array_intersect_key($kept, $this->load($locale));
        }

        $groups = [];
        foreach (array_keys($kept) as $key) {
            [$group, $name] = explode('.', $key, 2);
            $groups[$group][] = $name;
        }
        ksort($groups);

        $lines = ['<?php', '', self::BASELINE_COMMENT, '', 'return ['];
        foreach ($groups as $group => $names) {
            sort($names, SORT_STRING);
            $lines[] = "    '$group' => [";
            foreach (array_chunk($names, 4) as $chunk) {
                $lines[] = '        '.implode(', ', array_map(fn (string $name) => "'$name'", $chunk)).',';
            }
            $lines[] = '    ],';
        }
        $lines[] = '];';

        file_put_contents(lang_path(self::BASELINE), implode("\n", $lines)."\n");
        $this->info(count($kept).' keys recorded for '.count($optional).' optional languages.');
    }

    /** @return list<string> */
    private static function placeholders(string $text): array
    {
        preg_match_all('/(?<![A-Za-z0-9]):[a-z_]+/i', $text, $m);
        $found = array_unique($m[0]);
        sort($found);

        return $found;
    }

    /** @return list<string> Every literal key passed straight to __() or trans_choice(). */
    private function usedKeys(): array
    {
        $keys = [];
        foreach ([resource_path('views'), app_path()] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                if (preg_match_all("/\b(?:__|trans_choice)\(\s*'([a-z0-9_]+\.[a-z0-9_]+)'/", file_get_contents($file->getPathname()), $m)) {
                    array_push($keys, ...$m[1]);
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /** @return list<string> "webclient.key" for every tl('key') / tn('key') call in webclient/src. */
    private function webClientKeys(): array
    {
        $dir = base_path('webclient/src');
        if (! is_dir($dir)) {
            return [];
        }

        $keys = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            // Tests use made-up keys on purpose.
            if ($file->getExtension() !== 'ts' || str_ends_with($file->getFilename(), '.test.ts')) {
                continue;
            }
            if (preg_match_all("/\bh?t[ln]\(\s*'([a-z0-9_]+)'/", file_get_contents($file->getPathname()), $m)) {
                foreach ($m[1] as $key) {
                    $keys[] = 'webclient.'.$key;
                }
            }
        }

        return array_values(array_unique($keys));
    }
}
