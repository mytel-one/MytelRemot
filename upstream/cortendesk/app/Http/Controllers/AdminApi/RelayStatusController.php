<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\RelaySession;
use App\Models\Setting;
use App\Services\FleetDiagnostics;
use App\Services\RelayLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What the console knows about its relay servers (console area `setting`, the
 * Server settings page), read through FleetDiagnostics: the probes the
 * console already makes for its readiness and its diagnostics page. No
 * address, port or host name is in the answer — reachability, latency and the
 * state of the relay only.
 */
class RelayStatusController extends AdminApiController
{
    /** GET /api/v1/relay-status. */
    public function status(Request $request): JsonResponse
    {
        $diagnostics = app(FleetDiagnostics::class);
        $relay = $diagnostics->report()['services']['relay_server'];

        return $this->ok([
            // Every relay of the pool answers; an empty pool is not a readiness dependency,
            // exactly as in the console's own readiness.
            'ready' => (bool) $diagnostics->readiness()['relay_server'],
            'configured' => (bool) $relay['configured'],
            'reachable' => (bool) $relay['ok'],
            'latency_ms' => $relay['latency_ms'],
            'pool_size' => count(Setting::relayServers()),
            // The relay bundled with the console, which this console configures.
            'embedded' => RelayLimits::available(),
            // What the running relay uses (RelayLimits::live): null when it is not embedded or does not answer.
            'limits' => RelayLimits::available() ? app(RelayLimits::class)->live() : null,
            'active_relay_sessions' => RelaySession::query()->whereNull('ended_at')->count(),
            'checked_at' => now()->toIso8601String(),
        ]);
    }
}
