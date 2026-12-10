<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\AuditConnection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Connection sessions, read from the audit connection records (console area
 * `audit`, like the Connections screen): the recent ones and the ones still
 * open. The records are held to the actor's organization by the tenant scope
 * of the tenancy package (a record follows its device's organization).
 */
class SessionsController extends AdminApiController
{
    /** GET /api/v1/sessions — recent sessions, newest first. Filters: id, peer, action, path, conn_type, date_from, date_to. */
    public function index(Request $request): JsonResponse
    {
        $sessions = $this->filtered($request)
            ->when($request->filled('action'), fn (Builder $q) => $q->where('action', $request->query('action')))
            ->when($request->filled('date_from'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->query('date_to')))
            ->orderByDesc('id');

        return $this->paginate($request, $sessions, fn (AuditConnection $session) => $this->serialize($session));
    }

    /** GET /api/v1/sessions/active — sessions that have not been closed. Filters: id, peer, path, conn_type. */
    public function active(Request $request): JsonResponse
    {
        $request->validate(['action' => ['prohibited'], 'date_from' => ['prohibited'], 'date_to' => ['prohibited']]);

        $sessions = $this->filtered($request)->whereNull('closed_at')->orderByDesc('created_at');

        return $this->paginate($request, $sessions, fn (AuditConnection $session) => $this->serialize($session));
    }

    private function filtered(Request $request): Builder
    {
        $request->validate([
            'id' => ['nullable', 'string', 'max:255'],
            'peer' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', 'string', 'max:64'],
            'path' => ['nullable', 'string', Rule::in(['relay', 'lan', 'direct', 'unknown'])],
            'conn_type' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        return AuditConnection::query()
            ->when($request->filled('id'), fn (Builder $q) => $q->where('rustdesk_id', 'like', '%'.$request->query('id').'%'))
            ->when($request->filled('peer'), fn (Builder $q) => $q->where(fn (Builder $rows) => $rows
                ->where('from_peer', 'like', '%'.$request->query('peer').'%')
                ->orWhere('from_name', 'like', '%'.$request->query('peer').'%')))
            ->when($request->filled('path'), fn (Builder $q) => AuditConnection::whereTransport($q, $request->query('path')))
            ->when($request->filled('conn_type'), fn (Builder $q) => $q->where('conn_type', (int) $request->query('conn_type')));
    }

    /** @return array<string, mixed> */
    private function serialize(AuditConnection $session): array
    {
        return [
            'id' => $session->id,
            'rustdesk_id' => $session->rustdesk_id,
            'from_peer' => $session->from_peer,
            'from_name' => $session->from_name,
            'conn_type' => $session->conn_type === null ? null : (int) $session->conn_type,
            'conn_type_label' => $session->conn_type === null ? null : AuditConnection::englishTypeLabel((int) $session->conn_type),
            'path' => $session->path,
            'transport' => $session->transport(),
            'ip' => $session->ip,
            'session_id' => $session->session_id,
            'started_at' => $session->created_at?->toIso8601String(),
            'closed_at' => $session->closed_at?->toIso8601String(),
            'duration_seconds' => $session->created_at === null ? null
                : (int) $session->created_at->diffInSeconds($session->closed_at ?? now(), true),
            'disconnecting' => $session->isDisconnecting(),
        ];
    }
}
