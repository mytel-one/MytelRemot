<?php

/*
|--------------------------------------------------------------------------
| MyTel Remote security settings
|--------------------------------------------------------------------------
| Added by MyTel Remote on top of the upstream console. Every knob ships with
| its safe value, and none of them needs vendor infrastructure: an offline,
| self-hosted installation works with all of them left alone.
*/

return [

    /*
     * The first administrator, created by the seeders on first boot and only
     * when no administrator exists yet. The password has NO default on
     * purpose: without it nothing is created. It has to satisfy the password
     * policy below and is never written to a log.
     */
    'admin_username' => env('MYTEL_REMOTE_ADMIN_USERNAME', 'admin'),

    'admin_password' => env('MYTEL_REMOTE_ADMIN_PASSWORD'),

    /*
     * Password policy (App\Support\PasswordRules), enforced wherever a
     * password is set: invitation, reset, account page, user management and
     * the admin API. At least this many characters, with upper- and
     * lower-case letters and a number. Signing in never applies it, so a
     * password set before the policy keeps working. PasswordRules enforces
     * 12 as the floor: a deployment can tighten the policy from here but
     * not loosen it.
     */
    'password_min_length' => (int) env('MYTEL_REMOTE_PASSWORD_MIN_LENGTH', 12),

    /*
     * Also refuse passwords that appear in known data breaches. Off by
     * default because the lookup (Have I Been Pwned, k-anonymity: only a
     * five-character hash prefix leaves the server) needs outbound Internet
     * access. When the lookup cannot be completed the password is accepted
     * and the failure is reported to the logs.
     */
    'password_breach_check' => filter_var(env('MYTEL_REMOTE_PASSWORD_BREACH_CHECK', false), FILTER_VALIDATE_BOOL),

    /*
     * Value the seeders store for the console setting `require_device_approval`
     * when that setting has never been saved: on, so a device nobody has
     * seen before waits for an operator before it can be used. An operator's
     * saved choice on the Settings page is never overwritten.
     */
    'require_device_approval' => filter_var(env('MYTEL_REMOTE_REQUIRE_DEVICE_APPROVAL', true), FILTER_VALIDATE_BOOL),

    /*
     * How long after a device row is created a client that does not know the
     * row's uuid may still claim it (POST /api/sysinfo, POST /api/heartbeat).
     * A pending device stays claimable until it is approved; an approved one
     * only inside this window, or with a client token issued to that device.
     */
    'device_claim_window_minutes' => 15,

    /*
     * Content-Security-Policy. The enforced header always carries
     * frame-ancestors, base-uri, form-action and object-src, which no console
     * page depends on relaxing. The full policy below is sent as
     * Content-Security-Policy-Report-Only, so it can be tuned (in this file)
     * without breaking a page; set csp_enforce to send it as the enforced
     * header instead. See docs/SECURITY_HARDENING.md for what each directive
     * covers and what the console still needs from script-src.
     */
    'csp_enforce' => filter_var(env('MYTEL_REMOTE_CSP_ENFORCE', false), FILTER_VALIDATE_BOOL),

    'csp_policy' => implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' 'wasm-unsafe-eval'",
        "style-src 'self' 'unsafe-inline'",
        "img-src 'self' data: blob:",
        "font-src 'self' data:",
        "connect-src 'self' ws: wss:",
        "worker-src 'self' blob:",
        "frame-src 'self' blob:",
        "child-src 'self' blob:",
        "media-src 'self' blob:",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'none'",
    ]),

    // Where browsers post policy-violation reports (a collector the operator
    // runs, e.g. their own report endpoint). Empty sends no report-to.
    'csp_report_uri' => env('MYTEL_REMOTE_CSP_REPORT_URI', ''),

    /*
     * Strict-Transport-Security, switched off until the operator sets
     * MYTEL_REMOTE_HSTS=on. That is the one value the proxy of the built-in
     * TLS honours (docker/Caddyfile compares with "on" in the same way), so
     * both layers follow one switch. A browser keeps the promise for
     * hsts_max_age seconds, so it is never made for an installation whose
     * address is not final. When it is on, the header goes out only on HTTPS
     * responses (also behind a trusted TLS-terminating proxy). Remember the
     * promise before serving this host over plain HTTP again.
     */
    'hsts' => env('MYTEL_REMOTE_HSTS') === 'on',

    'hsts_max_age' => 30 * 24 * 60 * 60,

    // Development only: the demonstration data of scripts/dev/serve.sh. The seeder
    // refuses anything but a local environment with an SQLite database.
    'demo_password' => env('MYTEL_DEMO_PASSWORD', ''),
    'demo_username' => env('MYTEL_DEMO_USERNAME', 'demo-admin'),

];
