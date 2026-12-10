<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\User;
use App\MyTel\Api\TenantApi;
use App\MyTel\Models\Customer;
use App\MyTel\Models\CustomerNote;
use App\MyTel\Rules\InOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Customers of the organization (console area `customer`, like /customers), with their notes and devices. */
class CustomersController extends AdminApiController
{
    /** GET /api/v1/customers — filters: search (company, contact person, e-mail), is_active, account_manager_id. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'account_manager_id' => ['nullable', 'integer'],
        ]);

        $customers = Customer::query()
            ->with(['accountManager' => fn ($query) => $query->select('id', 'username')])
            ->withCount(['devices', 'supportCases'])
            ->when($request->filled('search'), fn (Builder $q) => $q->where(fn (Builder $rows) => $rows
                ->where('company', 'like', '%'.$request->query('search').'%')
                ->orWhere('contact_person', 'like', '%'.$request->query('search').'%')
                ->orWhere('email', 'like', '%'.$request->query('search').'%')))
            ->when($request->filled('is_active'), fn (Builder $q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('account_manager_id'), fn (Builder $q) => $q
                ->where('account_manager_id', (int) $request->query('account_manager_id')));

        // An account that is the contact of a customer and does not manage customers
        // has one customer to see, as on the page.
        $customers = $this->visibleTo($request, $customers);

        $customers = $this->organizationFilter($request, $customers)->orderBy('company')->orderBy('contact_person');

        return $this->paginate($request, $customers, fn (Customer $customer) => $this->serialize($customer));
    }

    /** POST /api/v1/customers. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:5000'],
            'labels' => ['nullable', 'array', 'max:50'],
            'labels.*' => ['string', 'max:100'],
            'account_manager_id' => ['nullable', 'integer', InOrganization::of(User::class)],
            'is_active' => ['sometimes', 'boolean'],
            'organization_id' => ['nullable', 'integer'],
        ]);

        $organizationId = TenantApi::requireOrganization($request, $data['organization_id'] ?? null);
        $manager = $this->managerOf($data['account_manager_id'] ?? null, $organizationId);

        $customer = Customer::create([
            'organization_id' => $organizationId,
            'company' => $data['company'] ?? null,
            'contact_person' => $data['contact_person'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'note' => $data['note'] ?? null,
            'labels' => self::labels($data['labels'] ?? []),
            'account_manager_id' => $manager?->getKey(),
            'is_active' => $data['is_active'] ?? true,
        ]);

        ConsoleAudit::record('customer.create', 'Created customer '.$customer->displayName().' (API)', 'customer', (string) $customer->getKey());

        return $this->created($this->serialize($this->detailed($customer)), 'Customer created.');
    }

    /** GET /api/v1/customers/{customer}. */
    public function show(Request $request, Customer $customer): JsonResponse
    {
        $this->visibleTo($request, $customer);

        return $this->ok($this->serialize($this->detailed($customer)));
    }

    /** PUT /api/v1/customers/{customer} — every field that is sent is set; one that is left out keeps its value. */
    public function update(Request $request, Customer $customer): JsonResponse
    {
        $this->visibleTo($request, $customer);

        $data = $request->validate([
            'company' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_person' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'labels' => ['sometimes', 'nullable', 'array', 'max:50'],
            'labels.*' => ['string', 'max:100'],
            'account_manager_id' => ['sometimes', 'nullable', 'integer', InOrganization::of(User::class)],
            'is_active' => ['sometimes', 'boolean'],
            'organization_id' => ['prohibited'],
        ]);

        if (array_key_exists('account_manager_id', $data)) {
            $this->managerOf($data['account_manager_id'], TenantApi::organizationIdOf($customer));
        }

        $customer->update([
            'company' => $data['company'] ?? $customer->company,
            'contact_person' => $data['contact_person'] ?? $customer->contact_person,
            'email' => $data['email'] ?? $customer->email,
            'phone' => $data['phone'] ?? $customer->phone,
            'note' => $data['note'] ?? $customer->note,
            'labels' => array_key_exists('labels', $data) ? self::labels($data['labels'] ?? []) : $customer->labels,
            'account_manager_id' => $data['account_manager_id'] ?? $customer->account_manager_id,
            'is_active' => $data['is_active'] ?? $customer->is_active,
        ]);

        ConsoleAudit::record('customer.update', 'Updated customer '.$customer->displayName().' (API)', 'customer', (string) $customer->getKey());

        return $this->ok($this->serialize($this->detailed($customer)), 'Customer updated.');
    }

    /** POST /api/v1/customers/{customer}/enable. */
    public function enable(Request $request, Customer $customer): JsonResponse
    {
        return $this->setActive($request, $customer, true);
    }

    /** POST /api/v1/customers/{customer}/disable. */
    public function disable(Request $request, Customer $customer): JsonResponse
    {
        return $this->setActive($request, $customer, false);
    }

    /** DELETE /api/v1/customers/{customer} — its notes, cases and assignments go with it. */
    public function destroy(Request $request, Customer $customer): JsonResponse
    {
        $this->visibleTo($request, $customer);

        $customer->delete();

        ConsoleAudit::record('customer.delete', 'Deleted customer '.$customer->displayName().' (API)', 'customer', (string) $customer->getKey());

        return $this->ok(null, 'Customer deleted.');
    }

    /** GET /api/v1/customers/{customer}/notes — newest first. */
    public function notes(Request $request, Customer $customer): JsonResponse
    {
        $this->visibleTo($request, $customer);

        return $this->ok($customer->notes()->with('author')->latest('id')->get()
            ->map(fn (CustomerNote $note) => $this->note($note))->values()->all());
    }

    /** POST /api/v1/customers/{customer}/notes — a note is appended, never edited. */
    public function storeNote(Request $request, Customer $customer): JsonResponse
    {
        $this->visibleTo($request, $customer);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $note = CustomerNote::create([
            'organization_id' => $customer->organization_id,
            'customer_id' => $customer->getKey(),
            'user_id' => $this->actor($request)->getKey(),
            'body' => trim($data['body']),
        ]);

        ConsoleAudit::record('customer.update', 'Added a note to customer '.$customer->displayName().' (API)', 'customer', (string) $customer->getKey());

        return $this->created($this->note($note->load('author')), 'Note added.');
    }

    /** GET /api/v1/customers/{customer}/devices — the devices assigned to the customer. */
    public function devices(Request $request, Customer $customer): JsonResponse
    {
        $this->visibleTo($request, $customer);

        return $this->ok($customer->devices()->orderBy('rustdesk_id')->get()
            ->map(fn (Device $device) => self::device($device))->values()->all());
    }

    /** POST /api/v1/customers/{customer}/devices — assign a device of the customer's organization. */
    public function attachDevice(Request $request, Customer $customer): JsonResponse
    {
        $this->visibleTo($request, $customer);

        $data = $request->validate(['device_id' => ['required', 'integer', self::deviceRule()]]);

        $device = Device::findOrFail($data['device_id']);
        TenantApi::assertOneOrganization('device_id', $customer, $device);

        $customer->devices()->syncWithoutDetaching([$device->getKey() => []]);
        DB::table('devices')->where('id', $device->getKey())->update(['customer_id' => $customer->getKey()]);

        ConsoleAudit::record('customer.update', 'Assigned device '.$device->rustdesk_id.' to customer '.$customer->displayName().' (API)', 'customer', (string) $customer->getKey());

        return $this->ok(self::device($device->fresh()), 'Device assigned.');
    }

    /** DELETE /api/v1/customers/{customer}/devices/{device} — a disabled device can be unassigned too. */
    public function detachDevice(Request $request, Customer $customer, Device $device): JsonResponse
    {
        $this->visibleTo($request, $customer);

        $assigned = DB::table('customer_device')
            ->where('customer_id', $customer->getKey())->where('device_id', $device->getKey())
            ->exists();

        if (! $assigned) {
            return $this->fail('The device is not assigned to this customer.', 404);
        }

        $customer->devices()->detach($device->getKey());
        DB::table('devices')->where('id', $device->getKey())->where('customer_id', $customer->getKey())
            ->update(['customer_id' => null]);

        ConsoleAudit::record('customer.update', 'Unassigned device '.$device->rustdesk_id.' from customer '.$customer->displayName().' (API)', 'customer', (string) $customer->getKey());

        return $this->ok(null, 'Device unassigned.');
    }

    private function setActive(Request $request, Customer $customer, bool $active): JsonResponse
    {
        $this->visibleTo($request, $customer);


        if ((bool) $customer->is_active !== $active) {
            $customer->update(['is_active' => $active]);
        }

        ConsoleAudit::record('customer.update', ($active ? 'Enabled' : 'Disabled').' customer '.$customer->displayName().' (API)', 'customer', (string) $customer->getKey());

        return $this->ok($this->serialize($this->detailed($customer)), $active ? 'Customer enabled.' : 'Customer disabled.');
    }

    /**
     * An account that is the contact of a customer and does not manage customers
     * (WorksInOrganization::ownCustomerId) has that one customer and no other:
     * any other id is not found for it.
     *
     * @param  Builder  $query
     * @return Builder|Customer
     */
    private function visibleTo(Request $request, Customer|Builder $query): mixed
    {
        $actor = $this->actor($request);
        $own = $actor->customer_id !== null && ! $actor->consoleAllows('customer', 'rw')
            ? (int) $actor->customer_id
            : null;

        if ($own === null) {
            return $query;
        }

        if ($query instanceof Customer) {
            abort_unless((int) $query->getKey() === $own, 404);

            return $query;
        }

        return $query->whereKey($own);
    }

    /** A device the actor may name: the tenant scope decides which, so this only words the refusal. */
    private static function deviceRule(): callable
    {
        return function (string $attribute, mixed $value, callable $fail): void {
            if (Device::query()->whereKey($value)->doesntExist()) {
                $fail('The device does not exist in this organization.');
            }
        };
    }

    /** The account manager, when there is one: it is looked up through the tenant scope and must be of the customer's organization. */
    private function managerOf(?int $id, ?int $organizationId): ?User
    {
        $manager = $id === null ? null : User::find($id);

        if ($manager !== null) {
            TenantApi::assertOneOrganization('account_manager_id',
                (new Customer)->forceFill(['organization_id' => $organizationId]), $manager);
        }

        return $manager;
    }

    /** A customer as the single-row answers show it: with its counts and its account manager. */
    private function detailed(Customer $customer): Customer
    {
        return $customer->loadCount(['devices', 'supportCases'])
            ->load(['accountManager' => fn ($query) => $query->select('id', 'username')]);
    }

    /** @param  array<int, mixed>  $labels  @return list<string>|null */
    private static function labels(array $labels): ?array
    {
        return collect($labels)->map(fn ($label) => trim((string) $label))->filter()->unique()->values()->all() ?: null;
    }

    /** @return array<string, mixed> */
    private function serialize(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'organization_id' => $customer->organization_id === null ? null : (int) $customer->organization_id,
            'company' => $customer->company,
            'contact_person' => $customer->contact_person,
            'display_name' => $customer->displayName(),
            'email' => $customer->email,
            'phone' => $customer->phone,
            'note' => $customer->note,
            'labels' => $customer->labels,
            'account_manager' => $customer->accountManager ? ['id' => $customer->accountManager->id, 'username' => $customer->accountManager->username] : null,
            'is_active' => (bool) $customer->is_active,
            'devices_count' => (int) $customer->devices_count,
            'support_cases_count' => (int) $customer->support_cases_count,
            'created_at' => $customer->created_at?->toIso8601String(),
            'updated_at' => $customer->updated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function note(CustomerNote $note): array
    {
        return [
            'id' => $note->id,
            'customer_id' => $note->customer_id === null ? null : (int) $note->customer_id,
            'body' => $note->body,
            'author' => $note->author ? ['id' => $note->author->id, 'username' => $note->author->username] : null,
            'created_at' => $note->created_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private static function device(Device $device): array
    {
        return [
            'id' => $device->id,
            'rustdesk_id' => $device->rustdesk_id,
            'alias' => $device->alias,
            'hostname' => $device->hostname,
            'platform' => $device->platform(),
        ];
    }
}
