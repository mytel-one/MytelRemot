<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\ConsoleAudit;
use App\Models\User;
use App\MyTel\Api\TenantApi;
use App\MyTel\Models\Customer;
use App\MyTel\Models\Team;
use App\MyTel\Rules\InOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Support teams (console area `team`, like /teams): the accounts in them and the customers they serve. */
class TeamsController extends AdminApiController
{
    /** GET /api/v1/teams — filter: search (name). */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:255']]);

        $teams = Team::query()
            ->withCount(['members', 'customers'])
            ->when($request->filled('search'), fn (Builder $q) => $q
                ->where('name', 'like', '%'.$request->query('search').'%'));

        $teams = $this->organizationFilter($request, $teams)->orderBy('name');

        return $this->paginate($request, $teams, fn (Team $team) => $this->serialize($team));
    }

    /** POST /api/v1/teams. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'organization_id' => ['nullable', 'integer'],
        ]);

        $team = Team::create([
            'organization_id' => TenantApi::requireOrganization($request, $data['organization_id'] ?? null),
            'name' => $data['name'],
            'note' => $data['note'] ?? null,
        ]);

        ConsoleAudit::record('team.create', 'Created team '.$team->name.' (API)', 'team', (string) $team->getKey());

        return $this->created($this->serialize($this->detailed($team)), 'Team created.');
    }

    /** GET /api/v1/teams/{team} — with its members and customers. */
    public function show(Team $team): JsonResponse
    {
        return $this->ok($this->serialize($this->detailed($team)));
    }

    /** PUT /api/v1/teams/{team} — every field that is sent is set; one that is left out keeps its value. */
    public function update(Request $request, Team $team): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
            'organization_id' => ['prohibited'],
        ]);

        $team->update([
            'name' => $data['name'] ?? $team->name,
            'note' => $data['note'] ?? $team->note,
        ]);

        ConsoleAudit::record('team.update', 'Updated team '.$team->name.' (API)', 'team', (string) $team->getKey());

        return $this->ok($this->serialize($this->detailed($team)), 'Team updated.');
    }

    /** DELETE /api/v1/teams/{team}. */
    public function destroy(Team $team): JsonResponse
    {
        $team->delete();

        ConsoleAudit::record('team.delete', 'Deleted team '.$team->name.' (API)', 'team', (string) $team->getKey());

        return $this->ok(null, 'Team deleted.');
    }

    /** POST /api/v1/teams/{team}/members — add an account of the team's organization; adding one already in it changes nothing. */
    public function addMember(Request $request, Team $team): JsonResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', InOrganization::of(User::class)]]);

        $user = User::findOrFail($data['user_id']);
        TenantApi::assertOneOrganization('user_id', $team, $user);

        $team->members()->syncWithoutDetaching([$user->getKey()]);

        ConsoleAudit::record('team.update', 'Added '.$user->username.' to team '.$team->name.' (API)', 'team', (string) $team->getKey());

        return $this->ok($this->serialize($this->detailed($team)), 'Member added.');
    }

    /** DELETE /api/v1/teams/{team}/members/{user}. */
    public function removeMember(Team $team, User $user): JsonResponse
    {
        $team->members()->detach($user->getKey());

        ConsoleAudit::record('team.update', 'Removed '.$user->username.' from team '.$team->name.' (API)', 'team', (string) $team->getKey());

        return $this->ok($this->serialize($this->detailed($team)), 'Member removed.');
    }

    /** POST /api/v1/teams/{team}/customers — a customer the team serves; one already assigned changes nothing. */
    public function addCustomer(Request $request, Team $team): JsonResponse
    {
        $data = $request->validate(['customer_id' => ['required', 'integer', InOrganization::of(Customer::class)]]);

        $customer = Customer::findOrFail($data['customer_id']);
        TenantApi::assertOneOrganization('customer_id', $team, $customer);

        $team->customers()->syncWithoutDetaching([$customer->getKey()]);

        ConsoleAudit::record('team.update', 'Assigned customer '.$customer->displayName().' to team '.$team->name.' (API)', 'team', (string) $team->getKey());

        return $this->ok($this->serialize($this->detailed($team)), 'Customer assigned.');
    }

    /** DELETE /api/v1/teams/{team}/customers/{customer}. */
    public function removeCustomer(Team $team, Customer $customer): JsonResponse
    {
        $team->customers()->detach($customer->getKey());

        ConsoleAudit::record('team.update', 'Unassigned customer '.$customer->displayName().' from team '.$team->name.' (API)', 'team', (string) $team->getKey());

        return $this->ok($this->serialize($this->detailed($team)), 'Customer unassigned.');
    }

    private function detailed(Team $team): Team
    {
        return $team->loadCount(['members', 'customers'])->load([
            'members' => fn ($query) => $query->orderBy('username'),
            'customers' => fn ($query) => $query->orderBy('company')->orderBy('contact_person'),
        ]);
    }

    /** @return array<string, mixed> */
    private function serialize(Team $team): array
    {
        $out = [
            'id' => $team->id,
            'organization_id' => $team->organization_id === null ? null : (int) $team->organization_id,
            'name' => $team->name,
            'note' => $team->note,
            'members_count' => (int) $team->members_count,
            'customers_count' => (int) $team->customers_count,
            'created_at' => $team->created_at?->toIso8601String(),
            'updated_at' => $team->updated_at?->toIso8601String(),
        ];

        if ($team->relationLoaded('members')) {
            $out['members'] = $team->members->map(fn (User $user) => ['id' => $user->id, 'username' => $user->username])->values()->all();
            $out['customers'] = $team->customers->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'company' => $customer->company,
                'contact_person' => $customer->contact_person,
            ])->values()->all();
        }

        return $out;
    }
}
