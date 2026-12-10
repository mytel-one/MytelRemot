<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Compares the running version (the VERSION file, via config) against the
 * VERSION file published for this product (config/brand.php). Cached so a
 * page load never waits on the network more than once every few hours.
 *
 * Off by default (brand.update_check): a self-hosted installation must not
 * depend on, or report to, anyone's infrastructure. The address that is
 * contacted belongs to this product; nothing here ever asks an upstream
 * project.
 */
class UpdateChecker
{
    private const CACHE_KEY = 'cortendesk.latest_version';

    /** Release page for a version: what changed, plus the pull lines. */
    public static function releaseNotesUrl(string $version): string
    {
        return rtrim((string) config('brand.releases_url'), '/').'/tag/v'.$version;
    }

    /** False unless brand.update_check turns the check on. */
    public static function enabled(): bool
    {
        return (bool) config('brand.update_check', false);
    }

    /** The VERSION file that is read, from brand.update_check_url. */
    public static function versionUrl(): string
    {
        return trim((string) config('brand.update_check_url'));
    }

    /** The newer version string if an upgrade is available, else null. */
    public static function upgradeAvailable(): ?string
    {
        $current = trim((string) config('cortendesk.api_version'));
        $latest = self::latestVersion();

        if (! $current || ! $latest) {
            return null;
        }

        return version_compare($latest, $current, '>') ? $latest : null;
    }

    /** Latest published version, cached ~6h. Empty string means "check failed". */
    public static function latestVersion(): ?string
    {
        if (! self::enabled() || self::versionUrl() === '') {
            return null;
        }

        // Never reach out during the test suite.
        if (app()->environment('testing')) {
            return Cache::get(self::CACHE_KEY) ?: null;
        }

        $value = Cache::remember(self::CACHE_KEY, now()->addHours(6), function () {
            try {
                $resp = Http::timeout(4)->get(self::versionUrl());

                return $resp->ok() ? trim($resp->body()) : '';
            } catch (\Throwable) {
                return ''; // cache the failure briefly; avoids hammering the host
            }
        });

        return $value ?: null;
    }
}
