<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\ConsoleAudit;
use App\MyTel\Api\TenantApi;
use App\MyTel\Models\Department;
use App\MyTel\Rules\InOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Departments of the organization (console area `organization`, like /departments). */
class DepartmentsController extends AdminApiController
{
    /** GET /api/v1/departments — filters: search (name), parent_id (id, or "root" for the top level). */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255'], 'parent_id' => ['nullable', 'string', 'max:64']]);

        $departments = Department::query()
            ->withCount('members')
            ->when($request->filled('search'), fn (Builder $q) => $q
                ->where('name', 'like', '%'.$request->query('search').'%'))
            ->when($request->filled('parent_id'), fn (Builder $q) => $request->query('parent_id') === 'root'
                ? $q->whereNull('parent_id')
                : $q->where('parent_id', (int) $request->query('parent_id')));

        $departments = $this->organizationFilter($request, $departments)->orderBy('name');

        return $this->paginate($request, $departments, fn (Department $department) => $this->serialize($department));
    }

    /** POST /api/v1/departments. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'parent_id' => ['nullable', 'integer', InOrganization::of(Department::class)],
            'organization_id' => ['nullable', 'integer'],
        ]);

        $organizationId = TenantApi::requireOrganization($request, $data['organization_id'] ?? null);
        $this->assertParentIsHere($data['parent_id'] ?? null, $organizationId);

        $department = Department::create([
            'organization_id' => $organizationId,
            'name' => $data['name'],
            'note' => $data['note'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
        ]);

        ConsoleAudit::record('department.create', 'Created department '.$department->name.' (API)', 'department', (string) $department->getKey());

        return $this->created($this->serialize($department->loadCount('members')), 'Department created.');
    }

    /** GET /api/v1/departments/{department}. */
    public function show(Department $department): JsonResponse
    {
        return $this->ok($this->serialize($department->loadCount('members')));
    }

    /** PUT /api/v1/departments/{department} — every field that is sent is set; one that is left out keeps its value. */
    public function update(Request $request, Department $department): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
            'parent_id' => ['sometimes', 'nullable', 'integer', InOrganization::of(Department::class)],
            'organization_id' => ['prohibited'],
        ]);

        if (array_key_exists('parent_id', $data)) {
            $this->assertParentIsHere($data['parent_id'], TenantApi::organizationIdOf($department), $department);
        }

        $department->update([
            'name' => $data['name'] ?? $department->name,
            'note' => $data['note'] ?? $department->note,
            'parent_id' => $data['parent_id'] ?? $department->parent_id,
        ]);

        ConsoleAudit::record('department.update', 'Updated department '.$department->name.' (API)', 'department', (string) $department->getKey());

        return $this->ok($this->serialize($department->loadCount('members')), 'Department updated.');
    }

    /** DELETE /api/v1/departments/{department} — its members and sub-departments move up to its parent. */
    public function destroy(Department $department): JsonResponse
    {
        $parentId = $department->parent_id;
        $id = $department->getKey();

        DB::table('users')->where('department_id', $id)->update(['department_id' => $parentId]);
        Department::where('parent_id', $id)->update(['parent_id' => $parentId]);
        $department->delete();

        ConsoleAudit::record('department.delete', 'Deleted department '.$department->name.' (API)', 'department', (string) $id);

        return $this->ok(null, 'Department deleted.');
    }

    /**
     * A parent is of the row's organization, and — on an update — is not the
     * row itself or one of its own descendants.
     */
    private function assertParentIsHere(?int $parentId, ?int $organizationId, ?Department $row = null): void
    {
        $parent = $parentId === null ? null : Department::find($parentId);

        if ($parent === null) {
            return;
        }

        TenantApi::assertOneOrganization('parent_id', $parent,
            (new Department)->forceFill(['organization_id' => $organizationId]));

        for ($ancestor = $row === null ? null : $parent, $guard = 0; $ancestor !== null && $guard++ < 100; $ancestor = $ancestor->parent) {
            if ($row !== null && (int) $ancestor->getKey() === (int) $row->getKey()) {
                throw ValidationException::withMessages(['parent_id' => 'A department cannot sit under itself or under one of its own sub-departments.']);
            }
        }
    }

    /** @return array<string, mixed> */
    private function serialize(Department $department): array
    {
        return [
            'id' => $department->id,
            'organization_id' => $department->organization_id === null ? null : (int) $department->organization_id,
            'parent_id' => $department->parent_id === null ? null : (int) $department->parent_id,
            'name' => $department->name,
            'note' => $department->note,
            'members_count' => (int) $department->members_count,
            'created_at' => $department->created_at?->toIso8601String(),
            'updated_at' => $department->updated_at?->toIso8601String(),
        ];
    }
}
