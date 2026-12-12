<?php

namespace App\MyTel\Livewire;

use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Livewire\Concerns\WorksInOrganization;
use App\MyTel\Models\Customer;
use App\MyTel\Models\CustomerNote;
use App\MyTel\Rules\InOrganization;
use App\MyTel\Support\OrganizationUsers;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** Customers of the organization, each with its devices, technicians, support cases and notes (console area `customer`). */
class Customers extends Component
{
    use WorksInOrganization;

    public string $search = '';

    public bool $showModal = false;

    public ?int $editing = null;

    public string $company = '';

    public string $contact_person = '';

    public string $email = '';

    public string $phone = '';

    public string $note = '';

    public string $labels = '';

    public ?int $account_manager_id = null;

    public bool $is_active = true;

    public ?int $selected = null;

    public string $deviceQuery = '';

    public string $technicianQuery = '';

    public string $noteBody = '';

    public bool $showContactModal = false;

    public string $contact_username = '';

    public string $contact_name = '';

    public string $contact_email = '';

    public string $contact_password = '';

    public function mount(): void
    {
        $this->authorizeConsole('customer');
    }

    public function create(): void
    {
        $this->authorizeConsole('customer', 'rw');

        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->visibleCustomers()->findOrFail($id);

        $this->resetForm();
        $this->editing = $customer->getKey();
        $this->company = (string) $customer->company;
        $this->contact_person = (string) $customer->contact_person;
        $this->email = (string) $customer->email;
        $this->phone = (string) $customer->phone;
        $this->note = (string) $customer->note;
        $this->labels = implode(', ', (array) ($customer->labels ?? []));
        $this->account_manager_id = $customer->account_manager_id === null ? null : (int) $customer->account_manager_id;
        $this->is_active = (bool) $customer->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorizeConsole('customer', 'rw');

        $validated = $this->validate([
            'company' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:5000'],
            'labels' => ['nullable', 'string', 'max:500'],
            'account_manager_id' => ['nullable', 'integer', InOrganization::of(User::class)],
            'is_active' => ['boolean'],
        ]);

        $attributes = [
            'organization_id' => $this->requireOrganization(),
            'company' => ($validated['company'] ?? '') !== '' ? $validated['company'] : null,
            'contact_person' => $validated['contact_person'],
            'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
            'phone' => ($validated['phone'] ?? '') !== '' ? $validated['phone'] : null,
            'note' => ($validated['note'] ?? '') !== '' ? $validated['note'] : null,
            'labels' => self::labels($validated['labels'] ?? ''),
            'account_manager_id' => ($validated['account_manager_id'] ?? '') !== '' ? (int) $validated['account_manager_id'] : null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        if ($this->editing !== null) {
            $this->visibleCustomers()->findOrFail($this->editing)->update($attributes);
        } else {
            $customer = Customer::create($attributes);
            $this->selected = $customer->getKey();
        }

        ConsoleAudit::record(
            $this->editing !== null ? 'customer.update' : 'customer.create',
            ($this->editing !== null ? 'Updated' : 'Created').' customer '.$attributes['contact_person'],
            'customer',
            (string) ($this->editing ?? $this->selected),
        );

        $this->notify(__('mytel.customer_saved'));
        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->visibleCustomers()->findOrFail($id);
        $customer->delete();

        ConsoleAudit::record('customer.delete', 'Deleted customer '.$customer->displayName(), 'customer', (string) $customer->getKey());

        $this->selected = null;
        $this->notify(__('mytel.customer_deleted'));
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->visibleCustomers()->findOrFail($id);
        $wasActive = (bool) $customer->is_active;
        $customer->update(['is_active' => ! $wasActive]);

        ConsoleAudit::record('customer.update', ($wasActive ? 'Disabled' : 'Enabled').' customer '.$customer->displayName(), 'customer', (string) $customer->getKey());
    }

    public function select(?int $id): void
    {
        $this->authorizeConsole('customer');

        // A contact of a customer has one customer to look at, whichever id was posted.
        if ($this->ownCustomerId() !== null) {
            $id = $this->ownCustomerId();
        }

        $this->selected = $id;
        $this->deviceQuery = '';
        $this->technicianQuery = '';
        $this->noteBody = '';
    }

    public function attachDevice(int $deviceId): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->selectedCustomer();
        $device = Device::findOrFail($deviceId);

        $customer->devices()->syncWithoutDetaching([$device->getKey() => []]);
        DB::table('devices')->where('id', $device->getKey())->update(['customer_id' => $customer->getKey()]);

        ConsoleAudit::record('customer.update', 'Assigned device '.$device->rustdesk_id.' to customer '.$customer->displayName(), 'customer', (string) $customer->getKey());
    }

    public function detachDevice(int $deviceId): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->selectedCustomer();
        $device = Device::findOrFail($deviceId);

        $customer->devices()->detach($device->getKey());
        DB::table('devices')->where('id', $device->getKey())->where('customer_id', $customer->getKey())->update(['customer_id' => null]);

        ConsoleAudit::record('customer.update', 'Unassigned device '.$device->rustdesk_id.' from customer '.$customer->displayName(), 'customer', (string) $customer->getKey());
    }

    public function attachTechnician(int $userId): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->selectedCustomer();
        $user = User::findOrFail($userId);

        $customer->technicians()->syncWithoutDetaching([$user->getKey() => []]);

        ConsoleAudit::record('customer.update', 'Assigned technician '.$user->username.' to customer '.$customer->displayName(), 'customer', (string) $customer->getKey());
    }

    public function detachTechnician(int $userId): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->selectedCustomer();
        $user = User::findOrFail($userId);

        $customer->technicians()->detach($user->getKey());

        ConsoleAudit::record('customer.update', 'Unassigned technician '.$user->username.' from customer '.$customer->displayName(), 'customer', (string) $customer->getKey());
    }

    /** A note is appended to the customer's record; a customer contact may add one to its own customer. */
    public function addNote(): void
    {
        if ($this->ownCustomerId() === null) {
            $this->authorizeConsole('customer', 'rw');
        }

        $customer = $this->selectedCustomer();

        $this->validate(['noteBody' => ['required', 'string', 'max:5000']], attributes: ['noteBody' => strtolower(__('mytel.note'))]);

        CustomerNote::create([
            'organization_id' => $customer->organization_id,
            'customer_id' => $customer->getKey(),
            'user_id' => auth()->id(),
            'body' => trim($this->noteBody),
        ]);

        ConsoleAudit::record('customer.update', 'Added a note to customer '.$customer->displayName(), 'customer', (string) $customer->getKey());

        $this->noteBody = '';
        $this->notify(__('mytel.note_added'));
    }

    /** A contact account for the customer: a user with the system `customer` role, linked to it. */
    public function createContact(): void
    {
        $this->authorizeConsole('customer', 'rw');

        $customer = $this->selectedCustomer();

        $this->validate(OrganizationUsers::rules('contact_'), attributes: [
            'contact_username' => strtolower(__('common.username')),
            'contact_name' => strtolower(__('common.name')),
            'contact_email' => strtolower(__('common.email')),
            'contact_password' => strtolower(__('common.password')),
        ]);

        $user = OrganizationUsers::create((int) $customer->organization_id, [
            'username' => $this->contact_username,
            'name' => $this->contact_name,
            'email' => $this->contact_email,
            'password' => $this->contact_password,
            'role_id' => optional(Role::query()->where('name', SystemRoles::CUSTOMER)->first())->getKey(),
            'customer_id' => $customer->getKey(),
        ]);

        ConsoleAudit::record('user.create', 'Created contact '.$user->username.' for customer '.$customer->displayName(), 'customer', (string) $customer->getKey());

        $this->notify(__('mytel.contact_created'));
        $this->closeContactModal();
    }

    public function closeContactModal(): void
    {
        $this->showContactModal = false;
        $this->reset('contact_username', 'contact_name', 'contact_email', 'contact_password');
        $this->resetValidation();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'company', 'contact_person', 'email', 'phone', 'note', 'labels', 'account_manager_id', 'is_active');
        $this->is_active = true;
        $this->resetValidation();
    }

    /** @return array<int, string>|null */
    private static function labels(string $labels): ?array
    {
        $labels = array_values(array_unique(array_filter(array_map('trim', explode(',', $labels)), fn ($label) => $label !== '')));

        return $labels === [] ? null : $labels;
    }

    /** The customers this account may look at: only its own, when it is a contact of one. */
    private function visibleCustomers()
    {
        return $this->inPickedOrganization(Customer::query())
            ->when($this->ownCustomerId() !== null, fn ($query) => $query->whereKey($this->ownCustomerId()));
    }

    private function selectedCustomer(): Customer
    {
        return $this->visibleCustomers()->findOrFail($this->selected ?? 0);
    }

    public function render()
    {
        $customer = $this->selected === null ? null : $this->visibleCustomers()
            ->with(['accountManager:id,username,name', 'devices:id,rustdesk_id,hostname,alias,status,last_online_at'])
            ->with(['technicians:id,username,name', 'notes.author:id,username,name'])
            ->findOrFail($this->selected);

        $staff = $this->inPickedOrganization(User::query())
            ->whereNull('customer_id')
            ->orderBy('username')
            ->limit(200)
            ->get(['id', 'username', 'name']);

        $deviceIds = $customer?->devices->pluck('id')->all() ?? [];
        $technicianIds = $customer?->technicians->pluck('id')->all() ?? [];

        $customers = $this->visibleCustomers()
            ->when($this->search !== '', fn ($query) => $query->where(fn ($rows) => $rows
                ->where('company', 'like', '%'.$this->search.'%')
                ->orWhere('contact_person', 'like', '%'.$this->search.'%')
                ->orWhere('email', 'like', '%'.$this->search.'%')))
            ->withCount(['devices', 'supportCases'])
            ->orderBy('company')->orderBy('contact_person')
            ->limit(200)
            ->get();

        return view('livewire.mytel.customers', [
            'customers' => $customers,
            'customer' => $customer,
            'cases' => $customer?->supportCases()->with('assignee:id,username')->latest('id')->limit(50)->get() ?? collect(),
            'staff' => $staff,
            'deviceCandidates' => $customer === null ? collect() : Device::query()
                ->whereKeyNot($deviceIds)
                ->when($this->deviceQuery !== '', fn ($query) => $query->where(fn ($rows) => $rows
                    ->where('rustdesk_id', 'like', '%'.$this->deviceQuery.'%')
                    ->orWhere('hostname', 'like', '%'.$this->deviceQuery.'%')
                    ->orWhere('alias', 'like', '%'.$this->deviceQuery.'%')))
                ->orderBy('rustdesk_id')
                ->limit(100)
                ->get(),
            'technicianCandidates' => $customer === null ? collect() : $staff->whereNotIn('id', $technicianIds)
                ->when($this->technicianQuery !== '', fn ($users) => $users->filter(fn (User $user) => str_contains(
                    strtolower($user->username.' '.$user->name),
                    strtolower($this->technicianQuery),
                )))
                ->take(100),
            'organizations' => $this->organizations(),
            'canManage' => $this->consoleAllows('customer', 'rw'),
            'listState' => $this->listState($customers->isEmpty()),
        ]);
    }
}
