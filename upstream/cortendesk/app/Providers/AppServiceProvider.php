<?php

namespace App\Providers;

use App\Contracts\HealthProbeLimiter;
use App\Contracts\IdServerConsole;
use App\Contracts\RelayConsole;
use App\Contracts\TcpProbe;
use App\Models\AlarmLog;
use App\Models\ApiToken;
use App\Models\AuditConnection;
use App\Models\AuditFileTransfer;
use App\Models\ClientToken;
use App\Models\ConsoleAudit;
use App\Models\LoginLog;
use App\Services\FileHealthProbeLimiter;
use App\Services\HbbrConsole;
use App\Services\HbbsConsole;
use App\Services\SocketTcpProbe;
use App\Support\AuditLogStream;
use App\Support\LocaleCarbonTranslator;
use App\Support\LocaleTranslator;
use App\Support\LocaleValidator;
use App\Support\ProductNameLoader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TcpProbe::class, SocketTcpProbe::class);
        $this->app->bind(HealthProbeLimiter::class, FileHealthProbeLimiter::class);
        $this->app->bind(RelayConsole::class, HbbrConsole::class);
        $this->app->bind(IdServerConsole::class, HbbsConsole::class);
        // Every translation line gets the product name in place of :product.
        $this->app->extend('translation.loader', fn ($loader) => new ProductNameLoader($loader));
        // ...and in Persian its counts with Persian digits, through the translator itself.
        $this->app->extend('translator', fn ($translator) => LocaleTranslator::wrap($translator));
    }

    /**
     * Copy each audit row to the audit log stream once it is saved
     * (AuditLogStream; a no-op unless CORTENDESK_AUDIT_LOG is on).
     * Sessions are written again when their state changes; closes done in
     * bulk are written by AuditConnection itself.
     */
    private function streamAuditRecords(): void
    {
        ConsoleAudit::created(fn (ConsoleAudit $row) => AuditLogStream::consoleAudit($row));
        LoginLog::created(fn (LoginLog $row) => AuditLogStream::login($row));
        AlarmLog::created(fn (AlarmLog $row) => AuditLogStream::alarm($row));
        AuditFileTransfer::created(fn (AuditFileTransfer $row) => AuditLogStream::fileTransfer($row));
        AuditConnection::created(fn (AuditConnection $row) => AuditLogStream::connection($row, created: true));
        AuditConnection::updated(function (AuditConnection $row) {
            if ($row->wasChanged('action')) {
                AuditLogStream::connection($row);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->streamAuditRecords();

        // Carbon keeps a translator of its own for diffForHumans(); it gets the
        // same Persian digits as the lines above.
        LocaleCarbonTranslator::install();

        // The numbers of a validation message are filled outside the translator
        // (min:12 into ":min"): this validator fills them in Persian digits.
        Validator::resolver(fn ($translator, $data, $rules, $messages, $attributes) => new LocaleValidator($translator, $data, $rules, $messages, $attributes));

        // The optional breach lookup (mytel.password_breach_check) must not
        // hold a password form for the framework's default 30 seconds when
        // the service is unreachable; the lookup then fails open, as upstream.
        // extend(): the framework binds the verifier lazily, after this runs.
        $this->app->extend(UncompromisedVerifier::class, function ($verifier, $app) {
            return new NotPwnedVerifier($app[HttpClientFactory::class], 5);
        });

        // Heartbeat, sysinfo and audit posts from RustDesk clients. A device
        // heartbeats every 15 s, every 3 s during a session (20 a minute), so
        // 120 leaves room. The per-address ceiling is for a whole fleet
        // behind one NAT: about 1,500 idle devices or 300 in sessions.
        //
        // Audit records carry no credential, so they are additionally capped
        // per device id on its own: changing address does not multiply what
        // one id may add to its own history (AuditController refuses the ids
        // that are not registered).
        RateLimiter::for('device-sync', function (Request $request) {
            $deviceId = (string) $request->input('id');

            return [
                Limit::perMinute(120)->by('device|'.$request->ip().'|'.$deviceId),
                Limit::perMinute(6000)->by('address|'.$request->ip()),
                ...$request->is('api/audit/*')
                    ? [Limit::perMinute(120)->by('audit-device|'.$deviceId)]
                    : [],
            ];
        });

        // Guard for the RustDesk client API: Authorization: Bearer <token>
        // issued by POST /api/login. Only its sha256 is stored (ClientToken),
        // so the lookup goes through the hash.
        Auth::viaRequest('client-token', function (Request $request) {
            $bearer = $request->bearerToken();
            if (! $bearer) {
                return null;
            }

            $token = ClientToken::findValid($bearer);

            if (! $token || ! $token->user || ! $token->user->is_active) {
                return null;
            }

            $token->forceFill(['last_used_at' => now()])->saveQuietly();
            $request->attributes->set('client_token', $token);

            return $token->user;
        });

        // Guard for the admin automation REST API (routes/api.php "admin-api"
        // group): Authorization: Bearer <cdk_...> from api_tokens. Per-route
        // permission is enforced separately by the api-token-can middleware.
        Auth::viaRequest('api-token', function (Request $request) {
            $bearer = $request->bearerToken();
            if (! $bearer) {
                return null;
            }

            $token = ApiToken::findValid($bearer);
            if (! $token) {
                return null;
            }

            // The creator account must still exist, be active, AND still hold
            // "manage API tokens" (PLAN D4). Admin-API tokens carry the owner's
            // power; if the owner is demoted, their tokens die with the
            // privilege (mirrors the way a disabled user's tokens are revoked).
            // consoleAllows returns true for is_admin, so nothing changes for
            // tokens owned by a full administrator.
            if (! $token->user || ! $token->user->is_active
                || ! $token->user->consoleAllows('token', 'rw')) {
                return null;
            }

            // Usage stamping + permission enforcement live in the
            // api-token-can middleware (reliable regardless of guard caching).
            $request->attributes->set('api_token', $token);

            return $token->user;
        });
    }
}
