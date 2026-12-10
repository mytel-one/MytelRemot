<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\ConsoleAudit;
use App\Models\User;
use App\MyTel\Api\TenantApi;
use App\MyTel\Models\Customer;
use App\MyTel\Models\SupportCase;
use App\MyTel\Rules\InOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Support cases of the organization (console area `support_case`, like /support-cases). */
class SupportCasesController extends AdminApiController
{
    /** GET /api/v1/support-cases — filters: customer_id, device_id, assignee_id, status, search, filter (open | done). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'device_id' => ['nullable', 'integer'],
            'assignee_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', Rule::in(SupportCase::STATUSES)],
            'search' => ['nullable', 'string', 'max:255'],
            'filter' => ['nullable', 'string', Rule::in(SupportCase::FILTERS)],
        ]);

        $cases = SupportCase::query()
            ->with(
                ['customer' => fn ($query) => $query->select('id', 'company', 'contact_person')],
                ['device' => fn ($query) => $query->select('id', 'rustdesk_id', 'alias', 'hostname')],
                ['assignee' => fn ($query) => $query->select('id', 'username')],
            )
            ->when($request->filled('customer_id'), fn (Builder $q) => $q->where('customer_id', (int) $request->query('customer_id')))
            ->when($request->filled('device_id'), fn (Builder $q) => $q->where('device_id', (int) $request->query('device_id')))
            ->when($request->filled('assignee_id'), fn (Builder $q) => $q->where('assignee_id', (int) $request->query('assignee_id')))
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->query('status')))
            ->when($request->filled('search'), fn (Builder $q) => $q->where(fn (Builder $rows) => $rows
                ->where('subject', 'like', '%'.$request->query('search').'%')
                ->orWhere('ticket_ref', 'like', '%'.$request->query('search').'%')))
            ->when($request->query('filter') === 'open', fn (Builder $q) => $q->whereIn('status', SupportCase::OPEN_STATUSES))
            ->when($request->query('filter') === 'done', fn (Builder $q) => $q->whereIn('status', [SupportCase::RESOLVED, SupportCase::CLOSED]));

        $cases = $this->organizationFilter($request, $this->ownCustomer($request, $cases))->orderByDesc('id');

        return $this->paginate($request, $cases, fn (SupportCase $case) => $this->serialize($case));
    }

    /** POST /api/v1/support-cases. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', InOrganization::of(Customer::class)],
            'device_id' => ['nullable', 'integer'],
            'ticket_ref' => ['nullable', 'string', 'max:64'],
            'subject' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(SupportCase::STATUSES)],
            'assignee_id' => ['nullable', 'integer', InOrganization::of(User::class)],
            'organization_id' => ['nullable', 'integer'],
        ]);

        // The customer first: a platform administrator who names no organization files the
        // case where its customer is.
        $customer = Customer::findOrFail($data['customer_id']);
        $organizationId = TenantApi::requireOrganization(
            $request, $data['organization_id'] ?? null, TenantApi::organizationIdOf($customer),
        );
        $this->assertCustomerIsHere($request, $customer, $organizationId);
        $this->assertDeviceIsOfCustomer($data['device_id'] ?? null, $customer);
        $this->assertAssigneeIsHere($data['assignee_id'] ?? null, $organizationId);

        $case = SupportCase::create([
            'organization_id' => $organizationId,
            'customer_id' => $customer->getKey(),
            'device_id' => $data['device_id'] ?? null,
            'ticket_ref' => $data['ticket_ref'] ?? null,
            'subject' => $data['subject'],
            'note' => $data['note'] ?? null,
            'status' => $data['status'] ?? SupportCase::OPEN,
            'assignee_id' => $data['assignee_id'] ?? null,
        ]);

        ConsoleAudit::record('support_case.create', 'Created support case '.$case->subject.' (API)', 'support_case', (string) $case->getKey());

        return $this->created($this->serialize($case->load(['customer', 'device', 'assignee'])), 'Support case created.');
    }

    /** GET /api/v1/support-cases/{supportCase}. */
    public function show(Request $request, SupportCase $supportCase): JsonResponse
    {
        $this->visibleTo($request, $supportCase);

        return $this->ok($this->serialize($supportCase->load(['customer', 'device', 'assignee'])));
    }

    /** PUT /api/v1/support-cases/{supportCase} — every field that is sent is set; one that is left out keeps its value. */
    public function update(Request $request, SupportCase $supportCase): JsonResponse
    {
        $this->visibleTo($request, $supportCase);

        $data = $request->validate([
            'customer_id' => ['sometimes', 'required', 'integer', InOrganization::of(Customer::class)],
            'device_id' => ['sometimes', 'nullable', 'integer'],
            'ticket_ref' => ['sometimes', 'nullable', 'string', 'max:64'],
            'subject' => ['sometimes', 'required', 'string', 'max:255'],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => ['sometimes', 'required', Rule::in(SupportCase::STATUSES)],
            'assignee_id' => ['sometimes', 'nullable', 'integer', InOrganization::of(User::class)],
            'organization_id' => ['prohibited'],
        ]);

        $organizationId = TenantApi::organizationIdOf($supportCase);
        $customer = array_key_exists('customer_id', $data)
            ? tap(Customer::findOrFail($data['customer_id']), fn (Customer $named) => $this->assertCustomerIsHere($request, $named, $organizationId))
            : $supportCase->customer;
        $this->assertDeviceIsOfCustomer($data['device_id'] ?? $supportCase->device_id, $customer);

        if (array_key_exists('assignee_id', $data)) {
            $this->assertAssigneeIsHere($data['assignee_id'], $organizationId);
        }

        $supportCase->update([
            'customer_id' => $customer?->getKey(),
            'device_id' => $data['device_id'] ?? $supportCase->device_id,
            'ticket_ref' => $data['ticket_ref'] ?? $supportCase->ticket_ref,
            'subject' => $data['subject'] ?? $supportCase->subject,
            'note' => $data['note'] ?? $supportCase->note,
            'status' => $data['status'] ?? $supportCase->status,
            'assignee_id' => $data['assignee_id'] ?? $supportCase->assignee_id,
        ]);

        ConsoleAudit::record('support_case.update', 'Updated support case '.$supportCase->subject.' (API)', 'support_case', (string) $supportCase->getKey());

        return $this->ok($this->serialize($supportCase->load(['customer', 'device', 'assignee'])), 'Support case updated.');
    }

    /** DELETE /api/v1/support-cases/{supportCase}. */
    public function destroy(Request $request, SupportCase $supportCase): JsonResponse
    {
        $this->visibleTo($request, $supportCase);

        $supportCase->delete();

        ConsoleAudit::record('support_case.delete', 'Deleted support case '.$supportCase->subject.' (API)', 'support_case', (string) $supportCase->getKey());

        return $this->ok(null, 'Support case deleted.');
    }

    /** The customer of a case: of the case's organization, and the own one when the account has a customer only. */
    private function assertCustomerIsHere(Request $request, Customer $customer, ?int $organizationId): void
    {
        TenantApi::assertOneOrganization('customer_id', (new SupportCase)->forceFill(['organization_id' => $organizationId]), $customer);

        if ($this->ownCustomerId($request) !== null && (int) $customer->getKey() !== $this->ownCustomerId($request)) {
            throw ValidationException::withMessages(['customer_id' => 'This account files cases for its own customer only.']);
        }
    }

    /** A case's device, when it has one, is assigned to that customer. */
    private function assertDeviceIsOfCustomer(?int $deviceId, ?Customer $customer): void
    {
        if ($deviceId === null) {
            return;
        }

        if ($customer === null) {
            $this->refuse('customer_id', 'The customer of the case is not there any more.');
        }

        if (! DB::table('customer_device')->where('customer_id', $customer->getKey())->where('device_id', $deviceId)->exists()) {
            throw ValidationException::withMessages(['device_id' => 'The device is not assigned to the customer of the case.']);
        }
    }

    private function assertAssigneeIsHere(?int $assigneeId, ?int $organizationId): void
    {
        $assignee = $assigneeId === null ? null : User::find($assigneeId);

        if ($assignee !== null) {
            TenantApi::assertOneOrganization('assignee_id', (new SupportCase)->forceFill(['organization_id' => $organizationId]), $assignee);
        }
    }

    /**
     * An account that is the contact of a customer and does not manage customers
     * (WorksInOrganization::ownCustomerId) has that customer's cases and no others.
     */
    private function ownCustomer(Request $request, Builder $query): Builder
    {
        $own = $this->ownCustomerId($request);

        return $own === null ? $query : $query->where('customer_id', $own);
    }

    private function visibleTo(Request $request, SupportCase $supportCase): void
    {
        $own = $this->ownCustomerId($request);

        if ($own !== null && (int) $supportCase->customer_id !== $own) {
            abort(404);
        }
    }

    private function ownCustomerId(Request $request): ?int
    {
        $actor = $this->actor($request);

        return $actor->customer_id !== null && ! $actor->consoleAllows('customer', 'rw')
            ? (int) $actor->customer_id
            : null;
    }

    /** @return array<string, mixed> */
    private function serialize(SupportCase $case): array
    {
        return [
            'id' => $case->id,
            'organization_id' => $case->organization_id === null ? null : (int) $case->organization_id,
            'customer_id' => $case->customer_id === null ? null : (int) $case->customer_id,
            'device_id' => $case->device_id === null ? null : (int) $case->device_id,
            'assignee_id' => $case->assignee_id === null ? null : (int) $case->assignee_id,
            'ticket_ref' => $case->ticket_ref,
            'subject' => $case->subject,
            'note' => $case->note,
            'status' => $case->status,
            'is_open' => $case->isOpen(),
            'customer' => $case->customer ? ['id' => $case->customer->id, 'company' => $case->customer->company, 'contact_person' => $case->customer->contact_person] : null,
            'device' => $case->device ? ['id' => $case->device->id, 'rustdesk_id' => $case->device->rustdesk_id, 'alias' => $case->device->alias, 'hostname' => $case->device->hostname] : null,
            'assignee' => $case->assignee ? ['id' => $case->assignee->id, 'username' => $case->assignee->username] : null,
            'created_at' => $case->created_at?->toIso8601String(),
            'updated_at' => $case->updated_at?->toIso8601String(),
        ];
    }
}
