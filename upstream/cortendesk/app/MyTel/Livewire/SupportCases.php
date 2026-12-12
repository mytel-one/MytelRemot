<?php

namespace App\MyTel\Livewire;

use App\Models\ConsoleAudit;
use App\Models\User;
use App\MyTel\Livewire\Concerns\WorksInOrganization;
use App\MyTel\Models\Customer;
use App\MyTel\Models\SupportCase;
use App\MyTel\Rules\InOrganization;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Support cases of the organization (console area `support_case`). */
class SupportCases extends Component
{
    use WorksInOrganization;

    #[Url(except: '')]
    public string $search = '';

    /** open (everything still to do) | done | all | one of SupportCase::FILTERABLE_STATUSES */
    #[Url(except: 'open')]
    public string $status = 'open';

    public bool $showModal = false;

    public ?int $editing = null;

    public ?int $customer_id = null;

    public ?int $device_id = null;

    public string $ticket_ref = '';

    public string $subject = '';

    public string $note = '';

    public string $case_status = SupportCase::OPEN;

    public ?int $assignee_id = null;

    public function mount(): void
    {
        $this->authorizeConsole('support_case');
    }

    public function create(): void
    {
        $this->authorizeConsole('support_case', 'rw');

        $this->resetForm();
        $this->customer_id = $this->ownCustomerId();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeConsole('support_case', 'rw');

        $supportCase = $this->visibleCases()->findOrFail($id);

        $this->resetForm();
        $this->editing = $supportCase->getKey();
        $this->customer_id = $supportCase->customer_id === null ? null : (int) $supportCase->customer_id;
        $this->device_id = $supportCase->device_id === null ? null : (int) $supportCase->device_id;
        $this->ticket_ref = (string) $supportCase->ticket_ref;
        $this->subject = (string) $supportCase->subject;
        $this->note = (string) $supportCase->note;
        $this->case_status = (string) $supportCase->status;
        $this->assignee_id = $supportCase->assignee_id === null ? null : (int) $supportCase->assignee_id;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorizeConsole('support_case', 'rw');

        $organizationId = $this->requireOrganization();

        // An account that is a contact of a customer files cases for that customer only.
        if ($this->ownCustomerId() !== null) {
            $this->customer_id = $this->ownCustomerId();
        }

        $validated = $this->validate([
            'customer_id' => ['required', 'integer', InOrganization::of(Customer::class)],
            'device_id' => ['nullable', 'integer'],
            'ticket_ref' => ['nullable', 'string', 'max:64'],
            'subject' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'case_status' => ['required', Rule::in(SupportCase::STATUSES)],
            'assignee_id' => ['nullable', 'integer', InOrganization::of(User::class)],
        ]);

        // The device, when there is one, has to belong to the customer of the case.
        $deviceId = $validated['device_id'] ?? null;

        if ($deviceId !== null && $deviceId !== ''
            && ! Customer::findOrFail($validated['customer_id'])->devices()->whereKey($deviceId)->exists()) {
            throw ValidationException::withMessages(['device_id' => __('mytel.error_device_not_of_customer')]);
        }

        $attributes = [
            'organization_id' => $organizationId,
            'customer_id' => (int) $validated['customer_id'],
            'device_id' => $deviceId === '' ? null : (int) $deviceId,
            'ticket_ref' => ($validated['ticket_ref'] ?? '') !== '' ? $validated['ticket_ref'] : null,
            'subject' => $validated['subject'],
            'note' => ($validated['note'] ?? '') !== '' ? $validated['note'] : null,
            'status' => $validated['case_status'],
            'assignee_id' => ($validated['assignee_id'] ?? '') !== '' ? (int) $validated['assignee_id'] : null,
        ];

        if ($this->editing !== null) {
            $this->visibleCases()->findOrFail($this->editing)->update($attributes);
        } else {
            SupportCase::create($attributes);
        }

        ConsoleAudit::record(
            $this->editing !== null ? 'support_case.update' : 'support_case.create',
            ($this->editing !== null ? 'Updated' : 'Created').' support case '.$attributes['subject'],
            'support_case',
            (string) ($this->editing ?? $attributes['ticket_ref'] ?? $attributes['subject']),
        );

        $this->notify(__('mytel.case_saved'));
        $this->closeModal();
    }

    public function changeStatus(int $id, string $status): void
    {
        $this->authorizeConsole('support_case', 'rw');

        $supportCase = $this->visibleCases()->findOrFail($id);
        $supportCase->update(['status' => $status]);

        ConsoleAudit::record('support_case.update', 'Set support case #'.$supportCase->getKey().' to '.$status, 'support_case', (string) $supportCase->getKey());

        $this->notify(__('mytel.case_status_changed'));
    }

    public function delete(int $id): void
    {
        $this->authorizeConsole('support_case', 'rw');

        $supportCase = $this->visibleCases()->findOrFail($id);
        $supportCase->delete();

        ConsoleAudit::record('support_case.delete', 'Deleted support case '.$supportCase->subject, 'support_case', (string) $supportCase->getKey());

        $this->notify(__('mytel.case_deleted'));
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'customer_id', 'device_id', 'ticket_ref', 'subject', 'note', 'case_status', 'assignee_id');
        $this->case_status = SupportCase::OPEN;
        $this->resetValidation();
    }

    /** The cases this account may work on: its customer's, when it is a contact of one. */
    private function visibleCases()
    {
        return $this->inPickedOrganization(SupportCase::query())
            ->when($this->ownCustomerId() !== null, fn ($query) => $query->where('customer_id', $this->ownCustomerId()));
    }

    public function render()
    {
        $ownCustomerId = $this->ownCustomerId();

        $cases = $this->visibleCases()
            ->with(['customer:id,company,contact_person', 'assignee:id,username,name', 'device:id,rustdesk_id,hostname,alias'])
            ->when($this->search !== '', fn ($query) => $query->where(fn ($rows) => $rows
                ->where('subject', 'like', '%'.$this->search.'%')
                ->orWhere('ticket_ref', 'like', '%'.$this->search.'%')))
            ->when($this->status === 'open', fn ($query) => $query->whereIn('status', SupportCase::OPEN_STATUSES))
            ->when($this->status === 'done', fn ($query) => $query->whereIn('status', [SupportCase::RESOLVED, SupportCase::CLOSED]))
            ->when(in_array($this->status, SupportCase::FILTERABLE_STATUSES, true), fn ($query) => $query->where('status', $this->status))
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $organizationId = $this->targetOrganizationId();

        return view('livewire.mytel.support-cases', [
            'cases' => $cases,
            'customers' => Customer::query()
                ->when($ownCustomerId !== null, fn ($query) => $query->whereKey($ownCustomerId))
                ->orderBy('company')->orderBy('contact_person')
                ->limit(200)
                ->get(['id', 'company', 'contact_person']),
            'staff' => $organizationId === null ? collect() : User::query()
                ->whereNull('customer_id')
                ->orderBy('username')
                ->limit(200)
                ->get(['id', 'username', 'name']),
            'customerDevices' => $this->customer_id === null ? collect() : Customer::find($this->customer_id)?->devices()->orderBy('rustdesk_id')->limit(200)->get(),
            'statuses' => SupportCase::STATUSES,
            'organizations' => $this->organizations(),
            'canManage' => $this->consoleAllows('support_case', 'rw'),
            'listState' => $this->listState($cases->isEmpty()),
        ]);
    }

    /**
     * What an empty list is, so that the list can say so. Besides `empty` and `filtered` (the
     * search box, or a status other than the two default picks), there is `queue`: the list
     * opens on what is still to do, and that queue is clear while finished cases exist.
     */
    protected function listState(bool $isEmpty): string
    {
        if (! $isEmpty) {
            return '';
        }

        $statusPicked = $this->status === 'done' || in_array($this->status, SupportCase::FILTERABLE_STATUSES, true);

        if ($this->search !== '' || $statusPicked) {
            return 'filtered';
        }

        return $this->visibleCases()->exists() ? 'queue' : 'empty';
    }
}
