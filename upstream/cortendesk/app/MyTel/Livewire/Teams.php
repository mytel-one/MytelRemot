<?php

namespace App\MyTel\Livewire;

use App\Models\ConsoleAudit;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Livewire\Concerns\WorksInOrganization;
use App\MyTel\Models\Customer;
use App\MyTel\Models\Team;
use App\MyTel\Rules\InOrganization;
use App\MyTel\Support\OrganizationUsers;
use Livewire\Component;

/** Support teams of the organization: technicians, membership, customer assignments (console area `team`). */
class Teams extends Component
{
    use WorksInOrganization;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editing = null;

    public string $name = '';

    public string $note = '';

    public ?int $selected = null;

    public string $memberQuery = '';

    public string $customerQuery = '';

    public bool $showTechnicianModal = false;

    public string $tech_username = '';

    public string $tech_name = '';

    public string $tech_email = '';

    public string $tech_password = '';

    public ?int $tech_role_id = null;

    public function mount(): void
    {
        $this->authorizeConsole('team');
    }

    public function create(): void
    {
        $this->authorizeConsole('team', 'rw');

        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeConsole('team', 'rw');

        $team = Team::findOrFail($id);

        $this->resetForm();
        $this->editing = $team->getKey();
        $this->name = (string) $team->name;
        $this->note = (string) $team->note;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorizeConsole('team', 'rw');

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $attributes = [
            'organization_id' => $this->requireOrganization(),
            'name' => $validated['name'],
            'note' => ($validated['note'] ?? '') !== '' ? $validated['note'] : null,
        ];

        if ($this->editing !== null) {
            Team::findOrFail($this->editing)->update($attributes);
        } else {
            $team = Team::create($attributes);
            $this->selected = $team->getKey();
        }

        ConsoleAudit::record(
            $this->editing !== null ? 'team.update' : 'team.create',
            ($this->editing !== null ? 'Updated' : 'Created').' team '.$attributes['name'],
            'team',
            (string) ($this->editing ?? $this->selected),
        );

        $this->notify(__('mytel.team_saved'));
        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $this->authorizeConsole('team', 'rw');

        $team = Team::findOrFail($id);
        $team->delete();

        ConsoleAudit::record('team.delete', 'Deleted team '.$team->name, 'team', (string) $team->getKey());

        $this->selected = null;
        $this->notify(__('mytel.team_deleted'));
    }

    public function select(?int $id): void
    {
        $this->authorizeConsole('team');

        $this->selected = $id;
        $this->memberQuery = '';
        $this->customerQuery = '';
    }

    public function toggleMember(int $userId): void
    {
        $this->authorizeConsole('team', 'rw');

        $team = Team::findOrFail($this->selected);
        $user = User::findOrFail($userId);

        if ($team->members()->whereKey($user->getKey())->exists()) {
            $team->members()->detach($user->getKey());
        } else {
            $team->members()->attach($user->getKey());
        }

        ConsoleAudit::record('team.update', 'Changed membership of team '.$team->name, 'team', (string) $team->getKey());
    }

    public function toggleCustomer(int $customerId): void
    {
        $this->authorizeConsole('team', 'rw');

        $team = Team::findOrFail($this->selected);
        $customer = Customer::findOrFail($customerId);

        if ($team->customers()->whereKey($customer->getKey())->exists()) {
            $team->customers()->detach($customer->getKey());
        } else {
            $team->customers()->attach($customer->getKey());
        }

        ConsoleAudit::record('team.update', 'Changed customer assignments of team '.$team->name, 'team', (string) $team->getKey());
    }

    public function createTechnician(): void
    {
        $this->authorizeConsole('team', 'rw');

        $organizationId = $this->requireOrganization();
        $grantable = $this->grantableRoles()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->validate(OrganizationUsers::rules('tech_') + [
            'tech_role_id' => ['nullable', 'integer', InOrganization::of(Role::class)],
        ], attributes: [
            'tech_username' => strtolower(__('common.username')),
            'tech_name' => strtolower(__('common.name')),
            'tech_email' => strtolower(__('common.email')),
            'tech_password' => strtolower(__('common.password')),
            'tech_role_id' => strtolower(__('common.role')),
        ]);

        if ($this->tech_role_id !== null && ! in_array((int) $this->tech_role_id, $grantable, true)) {
            $this->addError('tech_role_id', __('mytel.error_role_not_available'));

            return;
        }

        $user = OrganizationUsers::create($organizationId, [
            'username' => $this->tech_username,
            'name' => $this->tech_name,
            'email' => $this->tech_email,
            'password' => $this->tech_password,
            'role_id' => $this->tech_role_id,
        ]);

        ConsoleAudit::record('user.create', 'Created technician '.$user->username, 'user', (string) $user->getKey());

        $this->notify(__('mytel.technician_created'));
        $this->closeTechnicianModal();
    }

    public function closeTechnicianModal(): void
    {
        $this->showTechnicianModal = false;
        $this->reset('tech_username', 'tech_name', 'tech_email', 'tech_password', 'tech_role_id');
        $this->resetValidation();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'name', 'note');
        $this->resetValidation();
    }

    public function render()
    {
        $team = $this->selected === null ? null : Team::with(['members.role:id,name', 'customers'])->findOrFail($this->selected);

        $staff = $this->inPickedOrganization(User::query())
            ->whereNull('customer_id')
            ->with('role:id,name')
            ->when($this->memberQuery !== '', fn ($query) => $query->where(fn ($rows) => $rows
                ->where('username', 'like', '%'.$this->memberQuery.'%')
                ->orWhere('name', 'like', '%'.$this->memberQuery.'%')))
            ->orderBy('username')
            ->limit(200)
            ->get();

        $assignedCustomerIds = $team?->customers->pluck('id')->map(fn ($id) => (int) $id)->all() ?? [];

        $teams = $this->inPickedOrganization(Team::query())
            ->withCount(['members', 'customers'])
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->limit(200)
            ->get();

        return view('livewire.mytel.teams', [
            'teams' => $teams,
            'team' => $team,
            'memberIds' => $team?->members->pluck('id')->map(fn ($id) => (int) $id)->all() ?? [],
            'staff' => $staff,
            'customerCandidates' => $this->selected === null ? collect() : Customer::query()
                ->whereKeyNot($assignedCustomerIds)
                ->when($this->customerQuery !== '', fn ($query) => $query->where(fn ($rows) => $rows
                    ->where('company', 'like', '%'.$this->customerQuery.'%')
                    ->orWhere('contact_person', 'like', '%'.$this->customerQuery.'%')))
                ->orderBy('company')
                ->limit(100)
                ->get(),
            'roles' => $this->grantableRoles(),
            'organizations' => $this->organizations(),
            'canManage' => $this->consoleAllows('team', 'rw'),
            'listState' => $this->listState($teams->isEmpty()),
        ]);
    }
}
