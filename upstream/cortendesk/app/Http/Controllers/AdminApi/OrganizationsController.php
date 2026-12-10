<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\ConsoleAudit;
use App\MyTel\Api\TenantApi;
use App\MyTel\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Organizations, for platform administrators only (middleware PlatformOnly) —
 * the gate of the /organizations page. Every lookup goes through
 * TenantApi::organizations(), so the answer never depends on a binding that
 * would find a row for anybody.
 */
class OrganizationsController extends AdminApiController
{
    /** GET /api/v1/organizations — filters: search (name or slug), is_active. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255'], 'is_active' => ['nullable', 'boolean']]);

        $organizations = TenantApi::organizations()
            ->withCount(['users', 'devices'])
            ->when($request->filled('search'), fn (Builder $q) => $q->where(fn (Builder $rows) => $rows
                ->where('name', 'like', '%'.$request->query('search').'%')
                ->orWhere('slug', 'like', '%'.$request->query('search').'%')))
            ->when($request->filled('is_active'), fn (Builder $q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name');

        return $this->paginate($request, $organizations, fn (Organization $organization) => $this->serialize($organization));
    }

    /** POST /api/v1/organizations. */
    public function store(Request $request): JsonResponse
    {
        $organization = Organization::create($this->attributes($request->validate($this->rules(false))) + ['is_active' => true]);

        ConsoleAudit::record('organization.create', 'Created organization '.$organization->name.' (API)', 'organization', (string) $organization->getKey());

        return $this->created($this->serialize($organization->loadCount(['users', 'devices'])), 'Organization created.');
    }

    /** GET /api/v1/organizations/{id} (id or slug). */
    public function show(Request $request): JsonResponse
    {
        return $this->ok($this->serialize($this->find($request->route('id'))));
    }

    /**
     * PUT /api/v1/organizations/{id} — every field that is sent is set; one
     * that is left out keeps its value. `limits` replaces the whole set.
     */
    public function update(Request $request): JsonResponse
    {
        $organization = $this->find($request->route('id'));
        $attributes = $this->attributes($request->validate($this->rules(true)));

        if (array_key_exists('limits', $attributes)) {
            $this->assertLimitsHold($organization, $attributes['limits']);
        }

        $organization->update($attributes);

        ConsoleAudit::record('organization.update', 'Updated organization '.$organization->name.' (API)', 'organization', (string) $organization->getKey());

        return $this->ok($this->serialize($organization), 'Organization updated.');
    }

    /** POST /api/v1/organizations/{id}/enable — gives its accounts and devices back what disabling took. */
    public function enable(Request $request): JsonResponse
    {
        return $this->setActive($request, true);
    }

    /** POST /api/v1/organizations/{id}/disable — cuts off its accounts and devices (OrganizationSuspension). */
    public function disable(Request $request): JsonResponse
    {
        return $this->setActive($request, false);
    }

    /** DELETE /api/v1/organizations/{id} — only an organization nothing belongs to any more; the default one stays. */
    public function destroy(Request $request): JsonResponse
    {
        $organization = $this->find($request->route('id'));

        if ($organization->slug === Organization::DEFAULT_SLUG) {
            $this->refuse('id', 'The default organization cannot be deleted.');
        }

        if (! $organization->isEmpty()) {
            $this->refuse('id', 'The organization still has rows of its own; delete or move them first.');
        }

        $organization->delete();

        ConsoleAudit::record('organization.delete', 'Deleted organization '.$organization->name.' (API)', 'organization', (string) $organization->getKey());

        return $this->ok(null, 'Organization deleted.');
    }

    private function setActive(Request $request, bool $active): JsonResponse
    {
        $organization = $this->find($request->route('id'));

        if ((bool) $organization->is_active !== $active) {
            $organization->update(['is_active' => $active]);
        }

        ConsoleAudit::record('organization.update', ($active ? 'Enabled' : 'Disabled').' organization '.$organization->name.' (API)', 'organization', (string) $organization->getKey());

        return $this->ok($this->serialize($organization), $active ? 'Organization enabled.' : 'Organization disabled.');
    }

    private function find(mixed $id): Organization
    {
        $organization = TenantApi::organizations()
            ->where(is_numeric($id) ? 'id' : 'slug', is_numeric($id) ? (int) $id : (string) $id)
            ->first();

        if ($organization === null) {
            abort(404);
        }

        return $organization->loadCount(['users', 'devices']);
    }

    /**
     * On an update every field is optional, and `slug` is refused: it is the
     * key organizations are named by in webhooks and clients, so it is fixed
     * when the organization is created.
     *
     * @return array<string, list<string>>
     */
    private function rules(bool $updating): array
    {
        return [
            'name' => [$updating ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'slug' => [$updating ? 'prohibited' : 'nullable', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'note' => [$updating ? 'sometimes' : 'nullable', 'nullable', 'string', 'max:1000'],
            'labels' => [$updating ? 'sometimes' : 'nullable', 'nullable', 'array', 'max:50'],
            'labels.*' => ['string', 'max:100'],
            'limits' => [$updating ? 'sometimes' : 'nullable', 'nullable', 'array'],
            'limits.max_devices' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'limits.max_users' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'limits.max_concurrent_sessions' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'limits.plan' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The columns a validated payload sets. A field that is absent is absent
     * here too, so an update leaves it; `limits: null` lifts every limit.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $attributes = [];

        foreach (['name', 'note'] as $field) {
            if (array_key_exists($field, $data)) {
                $attributes[$field] = $data[$field];
            }
        }

        if (array_key_exists('slug', $data) && ($data['slug'] ?? null) !== null) {
            $attributes['slug'] = $data['slug'];
        }

        if (array_key_exists('labels', $data)) {
            $attributes['labels'] = collect($data['labels'] ?? [])
                ->map(fn ($label) => trim((string) $label))->filter()->unique()->values()->all() ?: null;
        }

        if (array_key_exists('limits', $data)) {
            $limits = $data['limits'] ?? [];

            $attributes['limits'] = array_filter([
                'max_devices' => $limits['max_devices'] ?? null,
                'max_users' => $limits['max_users'] ?? null,
                'max_concurrent_sessions' => $limits['max_concurrent_sessions'] ?? null,
                'plan' => ($limits['plan'] ?? null) !== null && $limits['plan'] !== '' ? $limits['plan'] : null,
            ], fn ($value) => $value !== null) ?: null;
        }

        if (array_key_exists('is_active', $data)) {
            $attributes['is_active'] = (bool) $data['is_active'];
        }

        return $attributes;
    }

    /** A limit below what the organization already has would not hold: refused, as on the page. */
    private function assertLimitsHold(Organization $organization, ?array $limits): void
    {
        foreach (['max_users' => 'users', 'max_devices' => 'devices'] as $field => $table) {
            $limit = $limits[$field] ?? null;

            if ($limit === null) {
                continue;
            }

            $used = DB::table($table)
                ->where('organization_id', $organization->getKey())
                ->when($table !== 'users', fn ($rows) => $rows->whereNull('deleted_at'))
                ->count();

            if ($limit < $used) {
                throw ValidationException::withMessages([
                    'limits.'.$field => "The organization already has {$used} of them; the limit cannot be below that.",
                ]);
            }
        }
    }

    /** @return array<string, mixed> */
    private function serialize(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'note' => $organization->note,
            'labels' => $organization->labels,
            'limits' => [
                'max_devices' => $organization->limit('max_devices'),
                'max_users' => $organization->limit('max_users'),
                'max_concurrent_sessions' => (int) ($organization->limits['max_concurrent_sessions'] ?? 0) ?: null,
                'plan' => $organization->plan(),
            ],
            'is_active' => (bool) $organization->is_active,
            'is_suspended' => $organization->isSuspended(),
            'disabled_at' => $organization->disabled_at?->toIso8601String(),
            'users_count' => (int) $organization->users_count,
            'devices_count' => (int) $organization->devices_count,
            'created_at' => $organization->created_at?->toIso8601String(),
            'updated_at' => $organization->updated_at?->toIso8601String(),
        ];
    }
}
