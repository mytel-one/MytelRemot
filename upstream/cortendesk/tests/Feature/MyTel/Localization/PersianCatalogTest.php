<?php

use App\Console\Commands\LangCheck;
use App\Support\Permissions;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

/*
 * lang/fa mirrors lang/en: the same files, the same keys in the same order,
 * every placeholder and plural form kept, and nothing left in English by
 * accident.
 */

// Read at load time, before the application exists: no lang_path() here.
$persianFiles = array_map(fn (string $path) => basename($path, '.php'), glob(dirname(__DIR__, 4).'/lang/en/*.php') ?: []);

/** @return array<string, string> "file.key" => text */
function persianFlat(string $locale, string $file): array
{
    $flat = [];
    foreach (Arr::dot((array) require lang_path("$locale/$file.php")) as $key => $text) {
        if (is_string($text)) {
            $flat["$file.$key"] = $text;
        }
    }

    return $flat;
}

/** @return array<string, string> "file.key" => text, for every file of a language */
function persianCatalog(string $locale): array
{
    $all = [];
    foreach (glob(lang_path("$locale/*.php")) ?: [] as $path) {
        $all += persianFlat($locale, basename($path, '.php'));
    }

    return $all;
}

it('has exactly the files English has', function () {
    $names = fn (string $locale) => array_map('basename', glob(lang_path("$locale/*.php")) ?: []);
    expect($names('fa'))->toBe($names('en'));
});

it('has exactly the keys of its English counterpart', function (string $file) {
    expect(is_file(lang_path("fa/$file.php")))->toBeTrue();

    $english = Arr::dot((array) require lang_path("en/$file.php"));
    $persian = Arr::dot((array) require lang_path("fa/$file.php"));

    expect(array_keys($persian))->toBe(array_keys($english))
        ->and(array_keys($persian))->not->toBe([])
        // Arr::dot() keeps an empty array (validation.custom) as a leaf: that one is fine.
        ->and(array_filter($persian, fn ($text) => $text === '' || (! is_string($text) && $text !== [])))->toBe([]);
})->with($persianFiles);

it('keeps every placeholder and plural form of the English text', function (string $file) {
    $result = LangCheck::diff('fa', persianFlat('en', $file), persianFlat('fa', $file), true, []);

    expect($result['problems'])->toBe([])->and($result['untranslated'])->toBe([]);
})->with($persianFiles);

it('leaves nothing in English besides the identifiers that are the same in both', function () {
    $same = [];
    foreach (persianCatalog('fa') as $key => $text) {
        if ($text === (persianCatalog('en')[$key] ?? null)) {
            $same[] = $key;
        }
    }

    // Acronyms and product names only. The platforms are named in Persian
    // (labels.platform_windows and the others); iOS and macOS are spelled the same
    // way in both. The second step is named in words in Persian (common.2fa).
    expect($same)->toBe([
        'common.cortendesk', 'common.ip', 'common.rustdesk_network_path',
        'devices.col_cpu', 'devices.col_ip', 'devices.col_uuid', 'devices.cpu', 'devices.rustdesk', 'devices.uuid',
        'diagnostics.app_version', 'diagnostics.smtp', 'labels.backup_target_ftp',
        'labels.platform_ios', 'labels.platform_macos',
        'settings.laravel', 'settings.php', 'webclient.fps',
    ]);
});

it('is written with Persian letters, Persian digits and no dashes', function () {
    $offenses = [];
    foreach (persianCatalog('fa') as $key => $text) {
        // Arabic ي and ك, Arabic-Indic digits, en and em dashes.
        if (preg_match('/[\x{064A}\x{0643}\x{0660}-\x{0669}\x{2013}\x{2014}]/u', $text)) {
            $offenses[] = $key;
        }
    }

    expect($offenses)->toBe([]);
});

it('writes numbers in Persian digits except for technical values', function () {
    $latin = [];
    foreach (persianCatalog('fa') as $key => $text) {
        if (preg_match('/[0-9]/', $text)) {
            $latin[] = $key;
        }
    }

    // Version numbers, ports, HTTP status codes, key and algorithm names and example addresses.
    expect($latin)->toBe([
        'account.scan_this_qr_code_with', 'backups.leave_empty_for_aws_minio', 'backups.plain_ftp_sends_password_in',
        'devices.release_id_unavailable', 'downloads.e_g_1_4_0', 'downloads.e_g_windows_64_bit',
        'labels.alarm_type_6', 'labels.backup_target_s3', 'labels.strategy_help_ice_servers', 'labels.strategy_help_id_whitelist',
        'logs.path_unknown_hint', 'mytel.webhooks_hint', 'mytel_ui.about_license_note', 'nav.about_license', 'settings.approved_devices_only_lets_signed',
        'settings.contents_of_id_ed25519_pub', 'settings.e_g_hbbs_example_com', 'settings.e_g_hbbs_example_com_2',
        'settings.implicit_tls_ssl_usually_port', 'settings.needs_cortendesk_server_1_1', 'settings.send_that_times_out_cannot',
        'settings.servers_ed25519_public_key_clients', 'settings.starttls_usually_port_587', 'settings.webclient_webrtc_help',
        'validation.ipv4', 'validation.ipv6', 'webclient.no_decoder_error', 'webclient.plain_http_no_h264', 'webclient.terminal_not_supported',
    ]);
});

it('names every area a role can grant in both complete languages', function () {
    // The role editor looks each area up as labels.resource_<code> and falls back to English.
    $missing = [];
    foreach (LangCheck::REQUIRED as $locale) {
        foreach (Permissions::CONSOLE_RESOURCES as $code) {
            foreach (['resource_'.$code, 'resource_hint_'.$code] as $key) {
                if (! Lang::has('labels.'.$key, $locale, false)) {
                    $missing[] = "$locale: labels.$key";
                }
            }
        }
    }

    expect($missing)->toBe([]);
});
