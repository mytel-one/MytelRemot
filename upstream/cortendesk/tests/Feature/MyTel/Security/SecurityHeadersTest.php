<?php

use App\Models\User;

/*
|--------------------------------------------------------------------------
| Security headers on every console response (App\Http\Middleware\SecurityHeaders)
|--------------------------------------------------------------------------
| What is enforced must not get in the way of the browser client (WebSockets,
| workers, WASM, blob and media sources), so the enforced policy carries only
| the directives no page needs relaxed; the full policy is reported only.
*/

/** The four directives that are enforced on every response. */
function securityEnforcedCsp(): string
{
    return "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'";
}

it('sends the enforced headers on a console page', function () {
    $response = $this->get('/login')->assertOk();

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeader('Content-Security-Policy', securityEnforcedCsp())
        ->assertHeaderMissing('Strict-Transport-Security');

    // Nothing the browser client depends on is restricted by the enforced policy.
    $enforced = strtolower($response->headers->get('Content-Security-Policy'));
    foreach (['default-src', 'script-src', 'style-src', 'img-src', 'font-src', 'connect-src', 'worker-src', 'media-src', 'frame-src'] as $directive) {
        expect($enforced)->not->toContain($directive);
    }
});

it('reports the full policy without enforcing it', function () {
    $reported = $this->get('/login')->assertOk()
        ->assertHeader('Content-Security-Policy-Report-Only', config('mytel.csp_policy'))
        ->headers->get('Content-Security-Policy-Report-Only');

    // The four always-enforced directives are part of it, and so is what the
    // browser client and the share page need to run.
    foreach ([
        "frame-ancestors 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "object-src 'none'",
        "connect-src 'self' ws: wss:",
        "worker-src 'self' blob:",
        "media-src 'self' blob:",
        "img-src 'self' data: blob:",
        "'wasm-unsafe-eval'",
    ] as $need) {
        expect($reported)->toContain($need);
    }
});

it('enforces the full policy when told to, and then reports nothing', function () {
    config(['mytel.csp_enforce' => true]);

    $this->get('/login')->assertOk()
        ->assertHeader('Content-Security-Policy', config('mytel.csp_policy'))
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
});

it('completes a tuned policy with the directives that are always enforced', function () {
    config(['mytel.csp_policy' => "default-src 'self'; script-src 'self'"]);

    $this->get('/login')->assertOk()
        ->assertHeader('Content-Security-Policy-Report-Only', "default-src 'self'; script-src 'self'; ".securityEnforcedCsp());
});

it('sends policy-violation reports where it is told to, without letting the address break the header', function () {
    config(['mytel.csp_report_uri' => "https://reports.example.com/csp\r\nX-Injected: 1"]);

    $reported = $this->get('/login')->assertOk()
        ->assertHeaderMissing('X-Injected')
        ->headers->get('Content-Security-Policy-Report-Only');

    expect($reported)->toContain('; report-uri "https://reports.example.com/csp')
        ->not->toContain("\r")
        ->not->toContain("\n");
});

it('leaves camera and microphone to the pages that run the browser client', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/webclient')->assertOk()
        ->assertHeader('Permissions-Policy', 'geolocation=()')
        ->assertHeader('Content-Security-Policy', securityEnforcedCsp());

    $this->get('/s')->assertOk()
        ->assertHeader('Permissions-Policy', 'geolocation=()');
});

it('keeps a stricter policy a page sets itself', function () {
    $this->get('/s')->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Frame-Options', 'DENY');
});

it('carries the headers on API, health and error responses', function () {
    $this->getJson('/api/version')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
    $this->get('/up')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->postJson('/api/login', [])->assertOk()->assertHeader('Content-Security-Policy', securityEnforcedCsp());
    $this->get('/no-such-page')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
});

// --- Strict-Transport-Security ----------------------------------------------
//
// Off until the operator switches it on: a browser keeps the promise for
// weeks, which an installation must not collect before its address is final
// (DEFECT_REGISTER.md, DEF-018).

it('sends no HSTS until it is switched on', function () {
    expect(config('mytel.hsts'))->toBeFalse();

    $this->get('https://localhost/login')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
});

it('is switched on by the one value the proxy honours too', function () {
    // The configuration file is read again for each value, as on a start of the application.
    $read = function ($value) {
        if ($value === null) {
            putenv('MYTEL_REMOTE_HSTS');
        } else {
            putenv("MYTEL_REMOTE_HSTS=$value");
        }

        return (require base_path('config/mytel.php'))['hsts'];
    };

    expect($read('on'))->toBeTrue()
        ->and($read(null))->toBeFalse()
        ->and($read('off'))->toBeFalse()
        ->and($read('yes'))->toBeFalse()
        ->and($read('true'))->toBeFalse()
        ->and($read('ON'))->toBeFalse();
    putenv('MYTEL_REMOTE_HSTS');
});

it('promises HTTPS only to a browser that already used it', function () {
    config(['mytel.hsts' => true]);

    $this->get('https://localhost/login')->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=2592000');

    $this->get('http://localhost/login')->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('recognizes HTTPS behind a trusted TLS-terminating proxy', function () {
    // The proxy hop is plain HTTP; the trusted proxy reports the original scheme.
    config(['mytel.hsts' => true]);
    $this->withServerVariables(['HTTP_X_FORWARDED_PROTO' => 'https'])
        ->get('/login')->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=2592000');

    // Switched off, the same request carries nothing.
    config(['mytel.hsts' => false]);
    $this->withServerVariables(['HTTP_X_FORWARDED_PROTO' => 'https'])
        ->get('/login')->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('ignores an HTTPS claim forwarded by an untrusted peer', function () {
    config(['mytel.hsts' => true]);
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50', 'HTTP_X_FORWARDED_PROTO' => 'https'])
        ->get('/login')->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('can be switched off, and its lifetime follows the configuration', function () {
    config(['mytel.hsts' => false]);
    $this->get('https://localhost/login')->assertOk()->assertHeaderMissing('Strict-Transport-Security');

    config(['mytel.hsts' => true, 'mytel.hsts_max_age' => 600]);
    $this->get('https://localhost/login')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=600');
});
