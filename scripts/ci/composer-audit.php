<?php

/*
 * Filters the answer of `composer audit --locked --format=json` with the
 * exception described in composer-audit.sh. It reads two files and a status
 * and starts no process:
 *
 *   php scripts/ci/composer-audit.php <audit.json> <composer.lock> <status of composer audit>
 *
 * Exit status: the status of the audit once the exception is applied. An
 * advisory that is not left out fails the run, as without this script; so
 * does an audit whose answer could not be read.
 */

declare(strict_types=1);

/*
 * advisory id => package, first release that is not affected, where the real
 * range was read. The advisory database writes the affected versions of these
 * two advisories for two release branches in one line, which Composer reads
 * as unbounded:
 *
 *   PKSA-4hy6-m98j-dz9f  ">=12.45.0|<13.27.0"     really >= 12.45.0, < 12.68.0 and >= 13.0.0, < 13.27.0
 *   PKSA-8qx3-n5y5-vvnd  "<11.44.1|>=12|<12.1.1"  really < 10.48.29, >= 11.0.0, < 11.44.1 and >= 12.0.0, < 12.1.1
 *
 * Read from the GitHub Advisory Database on 2026-12-10. An advisory is left
 * out only while the locked release is that release or a newer one; on an
 * older one it counts again. The rule errs towards reporting: it can leave
 * out too little on another branch, never too much.
 */
const NOT_AFFECTED_FROM = [
    'PKSA-4hy6-m98j-dz9f' => ['laravel/framework', '13.27.0', 'https://github.com/laravel/framework/security/advisories/GHSA-5wcm-3v2w-8362'],
    'PKSA-8qx3-n5y5-vvnd' => ['laravel/framework', '12.1.1', 'https://github.com/laravel/framework/security/advisories/GHSA-78fx-h6xr-vch4'],
];

$fail = static function (string $message, int $status = 2): never {
    fwrite(STDERR, 'composer-audit: '.$message."\n");
    exit($status);
};

[$script, $auditFile, $lockFile, $statusArgument] = $argv + [null, null, null, '0'];
is_string($auditFile) && is_file($auditFile) || $fail('the file with the answer of composer audit is missing');
is_string($lockFile) && is_file($lockFile) || $fail('composer.lock is missing');
$status = is_string($statusArgument) && ctype_digit($statusArgument) ? (int) $statusArgument : 2;

$read = static function (string $path): array {
    $decoded = json_decode((string) file_get_contents($path), true);

    return is_array($decoded) ? $decoded : [];
};

$locked = [];
foreach (['packages', 'packages-dev'] as $section) {
    foreach ($read($lockFile)[$section] ?? [] as $package) {
        if (isset($package['name'], $package['version'])) {
            $locked[(string) $package['name']] = (string) $package['version'];
        }
    }
}

$raw = (string) file_get_contents($auditFile);
$audit = json_decode($raw, true);
if (! is_array($audit) || ! array_key_exists('advisories', $audit)) {
    fwrite(STDOUT, $raw);
    $fail('the answer of composer audit could not be read', $status > 1 ? $status : 2);
}

// Composer 2.7 and newer: package => list of advisories. Older: one list.
$reported = [];
foreach (is_array($audit['advisories']) ? $audit['advisories'] : [] as $package => $advisories) {
    foreach ($advisories as $advisory) {
        if (is_array($advisory)) {
            $reported[] = [(string) $package, $advisory];
        }
    }
}
foreach (is_array($audit['abandoned'] ?? null) ? $audit['abandoned'] : [] as $package => $replacement) {
    fwrite(STDOUT, sprintf("ABANDONED   %s%s\n", $package, is_string($replacement) && $replacement !== '' ? ' (use '.$replacement.' instead)' : ''));
}

$kept = 0;
$leftOut = 0;
foreach ($reported as [$package, $advisory]) {
    $package = (string) ($advisory['packageName'] ?? $package);
    $id = (string) ($advisory['advisoryId'] ?? ($advisory['cve'] ?? '?'));
    $line = sprintf('%s  %s %s — %s (affected: %s) %s', $id, $package, $advisory['cve'] ?? '', $advisory['title'] ?? '', $advisory['affectedVersions'] ?? '', $advisory['link'] ?? '');

    $rule = NOT_AFFECTED_FROM[$id] ?? null;
    $version = $locked[$package] ?? null;
    if ($rule !== null && $rule[0] === $package && is_string($version)
        && preg_match('/^v?(\d+(?:\.\d+){0,3})$/', $version, $m)
        && version_compare($m[1], $rule[1], '>=')) {
        $leftOut++;
        fwrite(STDOUT, 'LEFT OUT     '.$line."\n");
        fwrite(STDOUT, sprintf("             does not affect %s %s (the locked release): its real range ends at %s; read from %s\n", $package, $version, $rule[1], $rule[2]));

        continue;
    }

    $kept++;
    fwrite(STDOUT, 'ADVISORY     '.$line."\n");
}

fwrite(STDOUT, sprintf("%d advisory(ies) reported, %d left out, %d open; locked packages: %d.\n", count($reported), $leftOut, $kept, count($locked)));

// Status 1 means "advisories found"; with nothing open it came from the entries that were left
// out, unless abandoned packages were reported, which fail the audit in the same way: their
// status is passed on. A larger status is a fault of the audit itself (an outdated lock) and is
// passed on too.
if ($kept > 0) {
    exit(max(1, $status));
}
$abandoned = is_array($audit['abandoned'] ?? null) ? count($audit['abandoned']) : 0;
exit($status > 1 || $abandoned > 0 ? $status : 0);
