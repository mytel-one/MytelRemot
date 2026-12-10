<?php

namespace App\Http\Controllers\AdminApi;

use App\MyTel\Api\Envelope;
use App\Services\FleetDiagnostics;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/health — the console's readiness as an API client sees it
 * (API-001): its version, and whether the database, the ID server and the
 * relay answer. The same checks as the public /health/ready probe
 * (FleetDiagnostics::readiness), with the version added: no address, host
 * name, port or internal detail is in the answer.
 */
class HealthController extends AdminApiController
{
    public function __invoke(FleetDiagnostics $diagnostics): JsonResponse
    {
        $readiness = $diagnostics->readiness();

        $data = [
            'version' => (string) config('cortendesk.api_version'),
            'database' => (bool) $readiness['database'],
            'id_server' => (bool) $readiness['id_server'],
            'relay_server' => (bool) $readiness['relay_server'],
            'ready' => (bool) $readiness['ready'],
        ];

        // Not ready is still an answer with its facts in `data`; the status and `code` say 503.
        return $data['ready']
            ? Envelope::ok($data)
            : response()->json(['code' => 503, 'data' => $data, 'message' => 'Not ready.'], 503);
    }
}
