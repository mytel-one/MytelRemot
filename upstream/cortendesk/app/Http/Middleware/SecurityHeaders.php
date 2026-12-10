<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response of the console.
 *
 * Enforced always:
 *  - X-Frame-Options: DENY and CSP frame-ancestors 'none': neither the
 *    console nor a share page can be framed (clickjacking).
 *  - X-Content-Type-Options: nosniff.
 *  - Referrer-Policy: strict-origin-when-cross-origin. A response that sets
 *    its own, stricter policy keeps it, as the share page does.
 *  - CSP base-uri 'self', form-action 'self', object-src 'none'. None of
 *    these touches what the browser client needs (WebSockets, workers, WASM,
 *    blob and media sources), so it runs on every page, the web client's.
 *  - Permissions-Policy: camera, microphone and geolocation are denied
 *    everywhere except the pages that run the browser client.
 *
 * The full Content-Security-Policy (mytel.csp_policy) goes out as
 * Content-Security-Policy-Report-Only, so that it can be tuned without
 * breaking a page; mytel.csp_enforce sends it enforced instead. See
 * docs/SECURITY_HARDENING.md.
 *
 * Strict-Transport-Security (mytel.hsts) is off until the operator switches
 * it on (MYTEL_REMOTE_HSTS=on), and is then sent only when the request is
 * HTTPS, directly or behind a trusted TLS-terminating proxy: a browser would
 * ignore it over plain HTTP anyway.
 *
 * Runs first in the global stack, so every response passes back through it,
 * error pages included.
 */
class SecurityHeaders
{
    /** Pages that run the browser client and may still use camera and microphone. */
    private const BROWSER_CLIENT_ROUTES = ['webclient', 'share.show'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ($this->headers($request) as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /** @return array<string, string> */
    private function headers(Request $request): array
    {
        $policy = $this->policy((string) config('mytel.csp_policy'));
        $reportUri = trim((string) config('mytel.csp_report_uri'));
        $reporting = $reportUri === '' ? '' : '; report-uri "'.preg_replace('/[\r\n"]+/', '', $reportUri).'"';

        $headers = [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => $request->routeIs(...self::BROWSER_CLIENT_ROUTES)
                ? 'geolocation=()'
                : 'camera=(), microphone=(), geolocation=()',
        ];

        if (config('mytel.csp_enforce')) {
            $headers['Content-Security-Policy'] = $policy.$reporting;
        } else {
            $headers['Content-Security-Policy'] = implode('; ', [
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
            ]);
            $headers['Content-Security-Policy-Report-Only'] = $policy.$reporting;
        }

        if (config('mytel.hsts') && $request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age='.(int) config('mytel.hsts_max_age', 2592000);
        }

        return $headers;
    }

    /** The full policy, with the always-enforced directives completed if a tuned policy dropped one. */
    private function policy(string $policy): string
    {
        $policy = trim(preg_replace('/[\r\n]+/', ' ', $policy) ?? '');

        foreach ([
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ] as $directive) {
            $name = strtok($directive, ' ');

            if (! preg_match('/(^|;)\s*'.$name.'\s/i', $policy.';')) {
                $policy .= '; '.$directive;
            }
        }

        return $policy;
    }
}
