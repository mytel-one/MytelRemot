<?php

namespace App\Http\Controllers;

use App\Services\FleetDiagnostics;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DiagnosticsController extends Controller
{
    public function index(FleetDiagnostics $diagnostics): View
    {
        return view('diagnostics.index', ['report' => $diagnostics->report()]);
    }

    public function export(FleetDiagnostics $diagnostics): StreamedResponse
    {
        // The file carries the name this console is configured as.
        $file = (Str::slug((string) config('brand.name')) ?: 'mytel-remote').'-diagnostics.json';

        return response()->streamDownload(function () use ($diagnostics): void {
            echo json_encode($diagnostics->sanitized(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $file, [
            'Cache-Control' => 'no-store, private',
            'Content-Type' => 'application/json',
        ]);
    }
}
