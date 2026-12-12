<?php

namespace App\MyTel\Livewire;

use App\Models\ConsoleAudit;
use App\MyTel\Livewire\Concerns\WorksInOrganization;
use App\MyTel\Models\Department;
use App\MyTel\Rules\InOrganization;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Departments of the organization (console area `organization`). */
class Departments extends Component
{
    use WorksInOrganization;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editing = null;

    public string $name = '';

    public string $note = '';

    public ?int $parent_id = null;

    public function mount(): void
    {
        $this->authorizeConsole('organization');
    }

    public function create(): void
    {
        $this->authorizeConsole('organization', 'rw');

        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeConsole('organization', 'rw');

        $department = Department::findOrFail($id);

        $this->resetForm();
        $this->editing = $department->getKey();
        $this->name = (string) $department->name;
        $this->note = (string) $department->note;
        $this->parent_id = $department->parent_id === null ? null : (int) $department->parent_id;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorizeConsole('organization', 'rw');

        $organizationId = $this->requireOrganization();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'parent_id' => ['nullable', 'integer', InOrganization::of(Department::class)],
        ]);

        // A department may not sit under itself or under one of its own descendants.
        $parentId = $validated['parent_id'] ?? null;
        $ancestor = Department::find($parentId);
        $guard = 0;

        while ($ancestor !== null && $this->editing !== null && $guard++ < 100) {
            if ((int) $ancestor->getKey() === (int) $this->editing) {
                throw ValidationException::withMessages(['parent_id' => __('mytel.error_department_cycle')]);
            }

            $ancestor = $ancestor->parent_id === null ? null : $ancestor->parent;
        }

        $attributes = [
            'organization_id' => $organizationId,
            'name' => $validated['name'],
            'note' => ($validated['note'] ?? '') !== '' ? $validated['note'] : null,
            'parent_id' => $parentId === '' ? null : $parentId,
        ];

        if ($this->editing !== null) {
            Department::findOrFail($this->editing)->update($attributes);
        } else {
            Department::create($attributes);
        }

        ConsoleAudit::record(
            $this->editing !== null ? 'department.update' : 'department.create',
            ($this->editing !== null ? 'Updated' : 'Created').' department '.$attributes['name'],
            'department',
            (string) ($this->editing ?? $attributes['name']),
        );

        $this->notify(__('mytel.department_saved'));
        $this->closeModal();
    }

    /** Deleting a department moves its members and sub-departments up to its parent. */
    public function delete(int $id): void
    {
        $this->authorizeConsole('organization', 'rw');

        $department = Department::findOrFail($id);
        $parentId = $department->parent_id;

        DB::table('users')->where('department_id', $department->getKey())->update(['department_id' => $parentId]);
        Department::where('parent_id', $department->getKey())->update(['parent_id' => $parentId]);
        $department->delete();

        ConsoleAudit::record('department.delete', 'Deleted department '.$department->name, 'department', (string) $department->getKey());

        $this->notify(__('mytel.department_deleted'));
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'name', 'note', 'parent_id');
        $this->resetValidation();
    }

    public function render()
    {
        $departments = $this->inPickedOrganization(Department::query())
            ->withCount('members')
            ->with('parent:id,name')
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->limit(200)
            ->get();

        return view('livewire.mytel.departments', [
            'departments' => $departments,
            'organizations' => $this->organizations(),
            'canManage' => $this->consoleAllows('organization', 'rw'),
            'listState' => $this->listState($departments->isEmpty()),
        ]);
    }
}
