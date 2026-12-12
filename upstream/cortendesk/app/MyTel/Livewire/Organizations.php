<?php

namespace App\MyTel\Livewire;

use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Livewire\Concerns\WorksInOrganization;
use App\MyTel\Models\Organization;
use App\MyTel\Rules\InOrganization;
use App\MyTel\Support\OrganizationLimits;
use App\MyTel\Support\OrganizationUsers;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The organizations of the installation, for platform administrators only (ADR-006).
 *
 * Also the one place where a row that belongs to no organization yet is given one: a
 * device that registered without a client token, and an account created before it was
 * filed. Giving a device an organization approves it, so the approval gate has its
 * "which organization" answer here.
 */
class Organizations extends Component
{
    use WorksInOrganization;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editing = null;

    public string $name = '';

    public string $note = '';

    public string $labels = '';

    public string $max_devices = '';

    public string $max_users = '';

    public string $max_concurrent_sessions = '';

    public string $plan = '';

    public ?int $selected = null;

    public string $deviceQuery = '';

    public bool $showMemberModal = false;

    public string $member_username = '';

    public string $member_name = '';

    public string $member_email = '';

    public string $member_password = '';

    public ?int $member_role_id = null;

    public function mount(): void
    {
        $this->guard();
    }

    public function create(): void
    {
        $this->guard();

        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->guard();

        $organization = Organization::findOrFail($id);

        $this->resetForm();
        $this->editing = $organization->getKey();
        $this->name = (string) $organization->name;
        $this->note = (string) $organization->note;
        $this->labels = implode(', ', (array) ($organization->labels ?? []));
        $this->max_devices = (string) ($organization->limits['max_devices'] ?? '');
        $this->max_users = (string) ($organization->limits['max_users'] ?? '');
        $this->max_concurrent_sessions = (string) ($organization->limits['max_concurrent_sessions'] ?? '');
        $this->plan = (string) ($organization->plan() ?? '');
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->guard();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'labels' => ['nullable', 'string', 'max:500'],
            'max_devices' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'max_users' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_concurrent_sessions' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'plan' => ['nullable', 'string', 'max:100'],
        ], attributes: [
            'max_devices' => strtolower(__('mytel.max_devices')),
            'max_users' => strtolower(__('mytel.max_users')),
            'max_concurrent_sessions' => strtolower(__('mytel.max_concurrent_sessions')),
        ]);

        // A limit below what the organization already has would make the form lie.
        if ($this->editing !== null) {
            $organization = Organization::findOrFail($this->editing);

            foreach (['max_users' => 'users', 'max_devices' => 'devices'] as $field => $table) {
                $used = DB::table($table)
                    ->where('organization_id', $organization->getKey())
                    ->when($table !== 'users', fn ($rows) => $rows->whereNull('deleted_at'))
                    ->count();

                $limit = $validated[$field] ?? null;

                // A field left empty lifts the limit; it is not a limit of zero.
                if ($limit !== null && $limit !== '' && (int) $limit < $used) {
                    throw ValidationException::withMessages([$field => __('mytel.error_limit_below_usage', ['count' => $used])]);
                }
            }
        }

        $limits = array_filter([
            'max_devices' => isset($validated['max_devices']) && $validated['max_devices'] !== '' ? (int) $validated['max_devices'] : null,
            'max_users' => isset($validated['max_users']) && $validated['max_users'] !== '' ? (int) $validated['max_users'] : null,
            'max_concurrent_sessions' => isset($validated['max_concurrent_sessions']) && $validated['max_concurrent_sessions'] !== '' ? (int) $validated['max_concurrent_sessions'] : null,
            'plan' => ($validated['plan'] ?? '') !== '' ? $validated['plan'] : null,
        ], fn ($value) => $value !== null);

        $attributes = [
            'name' => $validated['name'],
            'note' => ($validated['note'] ?? '') !== '' ? $validated['note'] : null,
            'labels' => self::labels($validated['labels'] ?? ''),
            'limits' => $limits === [] ? null : $limits,
        ];

        if ($this->editing !== null) {
            Organization::findOrFail($this->editing)->update($attributes);
        } else {
            $organization = Organization::create($attributes);
            $this->selected = $organization->getKey();
        }

        ConsoleAudit::record(
            $this->editing !== null ? 'organization.update' : 'organization.create',
            ($this->editing !== null ? 'Updated' : 'Created').' organization '.$attributes['name'],
            'organization',
            (string) ($this->editing ?? $this->selected),
        );

        $this->notify(__('mytel.organization_saved'));
        $this->closeModal();
    }

    /** Disabling cuts off the organization's accounts and devices; enabling gives them back. */
    public function toggleActive(int $id): void
    {
        $this->guard();

        $organization = Organization::findOrFail($id);
        $wasActive = (bool) $organization->is_active;
        $organization->update(['is_active' => ! $wasActive]);

        ConsoleAudit::record('organization.update', ($wasActive ? 'Disabled' : 'Enabled').' organization '.$organization->name, 'organization', (string) $organization->getKey());

        $this->notify($wasActive ? __('mytel.organization_disabled') : __('mytel.organization_enabled'));
    }

    /** An organization goes only when nothing belongs to it any more; the default one stays. */
    public function delete(int $id): void
    {
        $this->guard();

        $organization = Organization::findOrFail($id);

        if ($organization->slug === Organization::DEFAULT_SLUG || ! $organization->isEmpty()) {
            $this->notify(__('mytel.error_organization_not_empty'), 'danger');

            return;
        }

        $organization->delete();
        $this->selected = null;

        ConsoleAudit::record('organization.delete', 'Deleted organization '.$organization->name, 'organization', (string) $organization->getKey());

        $this->notify(__('mytel.organization_deleted'));
    }

    public function select(?int $id): void
    {
        $this->guard();

        $this->selected = $id;
        $this->deviceQuery = '';
    }

    /** Give a device that belongs to no organization its organization; that approves it. */
    public function assignDevice(int $deviceId): void
    {
        $this->guard();

        $organization = $this->selectedOrganization();
        $device = Device::withTrashed()->findOrFail($deviceId);

        if ($device->organization_id !== null || $device->trashed()) {
            abort(404);
        }

        OrganizationLimits::assertDevices((int) $organization->getKey());

        $device->forceFill([
            'organization_id' => $organization->getKey(),
            'status' => Device::STATUS_ACTIVE,
        ])->save();

        ConsoleAudit::record('device.assign', 'Assigned device '.$device->rustdesk_id.' to organization '.$organization->name.' and approved it', 'organization', (string) $organization->getKey());

        $this->notify(__('mytel.device_assigned'));
    }

    /** File an account that belongs to no organization into one. */
    public function assignUser(int $userId): void
    {
        $this->guard();

        $organization = $this->selectedOrganization();
        $user = User::findOrFail($userId);

        if ($user->is_admin || $user->organization_id !== null) {
            abort(404);
        }

        OrganizationLimits::assertUsers((int) $organization->getKey());

        // A role of another organization would not follow the account.
        $role = $user->role_id === null ? null : Role::find($user->role_id);

        $user->forceFill([
            'organization_id' => $organization->getKey(),
            'role_id' => $role !== null && ($role->organization_id === null || (int) $role->organization_id === (int) $organization->getKey())
                ? $role->getKey()
                : null,
        ])->save();

        ConsoleAudit::record('user.update', 'Assigned account '.$user->username.' to organization '.$organization->name, 'organization', (string) $organization->getKey());

        $this->notify(__('mytel.user_assigned'));
    }

    public function createMember(): void
    {
        $this->guard();

        $organization = $this->selectedOrganization();

        $this->validate(OrganizationUsers::rules('member_') + [
            'member_role_id' => ['nullable', 'integer', InOrganization::of(Role::class)],
        ], attributes: [
            'member_username' => strtolower(__('common.username')),
            'member_name' => strtolower(__('common.name')),
            'member_email' => strtolower(__('common.email')),
            'member_password' => strtolower(__('common.password')),
            'member_role_id' => strtolower(__('common.role')),
        ]);

        $role = $this->member_role_id === null ? null : Role::find($this->member_role_id);

        if ($this->member_role_id !== null && ($role === null || ! $this->roleUsableIn($role, $organization))) {
            $this->addError('member_role_id', __('mytel.error_role_not_available'));

            return;
        }

        $user = OrganizationUsers::create((int) $organization->getKey(), [
            'username' => $this->member_username,
            'name' => $this->member_name,
            'email' => $this->member_email,
            'password' => $this->member_password,
            'role_id' => $role?->getKey(),
        ]);

        ConsoleAudit::record('user.create', 'Created account '.$user->username.' in organization '.$organization->name, 'organization', (string) $organization->getKey());

        $this->notify(__('mytel.member_created'));
        $this->closeMemberModal();
    }

    public function closeMemberModal(): void
    {
        $this->showMemberModal = false;
        $this->reset('member_username', 'member_name', 'member_email', 'member_password', 'member_role_id');
        $this->resetValidation();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    /** Platform administrators only, on every action: the Livewire endpoint has no route gate. */
    private function guard(): void
    {
        abort_unless($this->isPlatform(), 403);
    }

    private function selectedOrganization(): Organization
    {
        return Organization::findOrFail($this->selected ?? 0);
    }

    /** A role an account of the organization may hold: the platform's shared ones, or the organization's own. */
    private function roleUsableIn(Role $role, Organization $organization): bool
    {
        return ! SystemRoles::isPlatformOnly($role->name)
            && ($role->organization_id === null || (int) $role->organization_id === (int) $organization->getKey());
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'name', 'note', 'labels', 'max_devices', 'max_users', 'max_concurrent_sessions', 'plan');
        $this->resetValidation();
    }

    /** @return array<int, string>|null */
    private static function labels(string $labels): ?array
    {
        $labels = array_values(array_unique(array_filter(array_map('trim', explode(',', $labels)), fn ($label) => $label !== '')));

        return $labels === [] ? null : $labels;
    }

    public function render()
    {
        $organization = $this->selected === null ? null : Organization::withCount(['users', 'devices'])->findOrFail($this->selected);

        $organizations = Organization::withCount(['users', 'devices'])
            ->when($this->search !== '', fn ($query) => $query->where(fn ($rows) => $rows
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('slug', 'like', '%'.$this->search.'%')))
            ->orderBy('name')
            ->limit(200)
            ->get();

        return view('livewire.mytel.organizations', [
            'organizations' => $organizations,
            'organization' => $organization,
            'members' => $organization === null ? collect() : User::with('role:id,name')
                ->where('organization_id', $organization->getKey())
                ->orderBy('username')
                ->limit(200)
                ->get(),
            'pendingDevices' => $organization?->devices()->where('status', Device::STATUS_PENDING)->count() ?? 0,
            'unassignedDevices' => $organization === null ? collect() : Device::query()
                ->whereNull('organization_id')
                ->when($this->deviceQuery !== '', fn ($query) => $query->where(fn ($rows) => $rows
                    ->where('rustdesk_id', 'like', '%'.$this->deviceQuery.'%')
                    ->orWhere('hostname', 'like', '%'.$this->deviceQuery.'%')))
                ->orderBy('id')
                ->limit(100)
                ->get(),
            'unassignedUsers' => $organization === null ? collect() : User::with('role:id,name')
                ->whereNull('organization_id')
                ->where('is_admin', false)
                ->orderBy('username')
                ->limit(100)
                ->get(),
            'roles' => Role::orderBy('name')->get()->filter(fn (Role $role) => $organization !== null && $this->roleUsableIn($role, $organization))->values(),
            'listState' => $this->listState($organizations->isEmpty()),
        ]);
    }
}
