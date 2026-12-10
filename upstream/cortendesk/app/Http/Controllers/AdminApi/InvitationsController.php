<?php

namespace App\Http\Controllers\AdminApi;

use App\Livewire\Concerns\AuthorizesConsole;
use App\Mail\UserInvitation;
use App\Models\ConsoleAudit;
use App\Models\DeviceGroup;
use App\Models\Invitation;
use App\Models\UserGroup;
use App\MyTel\Api\TenantApi;
use App\MyTel\Rules\InOrganization;
use App\Services\MailSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Invitations to create a console account (console area `user`, like the
 * invitation manager). Creating one delivers the link by mail exactly as the
 * page does, and the answer carries the accept link once: only its hash is
 * stored, so it cannot be shown again — re-create (revoke, then create) to get
 * a new one.
 *
 * As through the users endpoint, administrator is never granted here: an
 * `is_admin` field is refused, whoever signs the request.
 */
class InvitationsController extends AdminApiController
{
    /** GET /api/v1/invitations — status: pending (default) | expired | accepted | all. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'string', Rule::in(['pending', 'expired', 'accepted', 'all'])]]);

        $invitations = Invitation::query()
            ->with('inviter')
            ->where(fn (Builder $q) => match ($request->query('status', 'pending')) {
                'accepted' => $q->whereNotNull('accepted_at'),
                'expired' => $q->whereNull('accepted_at')->where('expires_at', '<=', now()),
                'all' => $q->whereRaw('1 = 1'),
                default => $q->whereNull('accepted_at')->where('expires_at', '>', now()),
            });

        $invitations = $this->organizationFilter($request, $invitations)->orderByDesc('id');

        return $this->paginate($request, $invitations, fn (Invitation $invitation) => $this->serialize($invitation));
    }

    /** POST /api/v1/invitations. */
    public function store(Request $request): JsonResponse
    {
        $live = fn ($q) => $q->whereNull('accepted_at')->where('expires_at', '>', now());

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email'), Rule::unique('invitations', 'email')->where($live)],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username'), Rule::unique('invitations', 'username')->where($live)],
            'name' => ['nullable', 'string', 'max:255'],
            'user_group_ids' => ['sometimes', 'array', 'max:100'],
            'user_group_ids.*' => ['integer', InOrganization::of(UserGroup::class)],
            'device_group_ids' => ['sometimes', 'array', 'max:100'],
            'device_group_ids.*' => ['integer', InOrganization::of(DeviceGroup::class)],
            'organization_id' => ['nullable', 'integer'],
            'is_admin' => ['prohibited'],
        ]);

        $actor = $this->actor($request);
        $organizationId = TenantApi::requireOrganization($request, $data['organization_id'] ?? null);

        $deviceGroups = array_map('intval', $data['device_group_ids'] ?? []);
        $userGroups = array_map('intval', $data['user_group_ids'] ?? []);

        if (! TenantApi::isPlatform($request)) {
            // The page drops what the account could not hand out; a script gets a refusal instead,
            // so what was asked for and what was granted never differ silently.
            if (array_diff($deviceGroups, $this->grantable()->deviceGroups($deviceGroups)) !== []) {
                throw ValidationException::withMessages(['device_group_ids' => 'This account cannot grant one of these device groups.']);
            }

            if (array_diff($userGroups, $this->grantable()->userGroups($userGroups)) !== []) {
                throw ValidationException::withMessages(['user_group_ids' => 'One of these user groups grants a device folder this account cannot grant.']);
            }
        }

        [$invitation, $plain] = Invitation::issue($data + ['is_admin' => false, 'device_group_ids' => $deviceGroups, 'user_group_ids' => $userGroups], $actor);

        // A platform administrator who names an organization files the invitation there; one
        // who names none leaves it where the tenant hook filed it. Any other account has had
        // its own organization already (OrganizationAssignment).
        if (TenantApi::isPlatform($request) && array_key_exists('organization_id', $data)) {
            $invitation->forceFill(['organization_id' => $organizationId])->saveQuietly();
        }

        $acceptUrl = route('invite.show', $plain);
        $mailSent = app(MailSettings::class)->send(
            new UserInvitation($invitation, $acceptUrl, $actor->displayName()),
            $invitation->email,
        );

        ConsoleAudit::record('user.invite', 'Invited '.$invitation->email.' as '.$invitation->username.' (API)', 'invitation', (string) $invitation->getKey());

        return $this->created($this->serialize($invitation) + ['accept_url' => $acceptUrl, 'mail_sent' => $mailSent], 'Invitation created.');
    }

    /** DELETE /api/v1/invitations/{invitation} — revoke: the link stops working at once. */
    public function destroy(Request $request, Invitation $invitation): JsonResponse
    {
        if ($invitation->accepted_at !== null) {
            $this->refuse('id', 'The invitation was already accepted; its account exists, so there is nothing to revoke.');
        }

        if (! $this->mayManage($request, $invitation)) {
            return $this->fail('This invitation carries more than this account can grant, so it is not this account\'s to revoke.', 403);
        }

        $invitation->delete();

        ConsoleAudit::record('user.invite-revoke', 'Revoked the invitation for '.$invitation->email.' (API)', 'invitation', (string) $invitation->getKey());

        return $this->ok(['id' => (int) $invitation->getKey(), 'email' => $invitation->email, 'revoked' => true], 'Invitation revoked.');
    }

    /**
     * The console's own answer to "which of these groups could this account
     * hand out" (AuthorizesConsole), used unchanged, so the API never grants
     * more than the invitation page does.
     */
    private function grantable(): object
    {
        return new class
        {
            use AuthorizesConsole;

            /** @param  array<int, mixed>  $ids  @return array<int, int> */
            public function deviceGroups(array $ids): array
            {
                return $this->grantableDeviceGroupIds($ids);
            }

            /** @param  array<int, mixed>  $ids  @return array<int, int> */
            public function userGroups(array $ids): array
            {
                return $this->grantableUserGroupIds($ids);
            }
        };
    }

    /** Could this account have created that invitation? (InvitationManager::mayManage.) */
    private function mayManage(Request $request, Invitation $invitation): bool
    {
        if (TenantApi::isPlatform($request)) {
            return true;
        }

        if ($invitation->is_admin) {
            return false;
        }

        $deviceGroups = array_map('intval', $invitation->device_group_ids ?? []);
        $userGroups = array_map('intval', $invitation->user_group_ids ?? []);

        return array_diff($deviceGroups, $this->grantable()->deviceGroups($deviceGroups)) === []
            && array_diff($userGroups, $this->grantable()->userGroups($userGroups)) === [];
    }

    /** @return array<string, mixed> */
    private function serialize(Invitation $invitation): array
    {
        return [
            'id' => $invitation->id,
            'organization_id' => $invitation->organization_id === null ? null : (int) $invitation->organization_id,
            'email' => $invitation->email,
            'username' => $invitation->username,
            'name' => $invitation->name,
            'is_admin' => (bool) $invitation->is_admin,
            'user_group_ids' => array_map('intval', $invitation->user_group_ids ?? []),
            'device_group_ids' => array_map('intval', $invitation->device_group_ids ?? []),
            'invited_by' => $invitation->inviter ? ['id' => $invitation->inviter->id, 'username' => $invitation->inviter->username] : null,
            'status' => $invitation->accepted_at !== null ? 'accepted' : ($invitation->isExpired() ? 'expired' : 'pending'),
            'expires_at' => $invitation->expires_at?->toIso8601String(),
            'accepted_at' => $invitation->accepted_at?->toIso8601String(),
            'accepted_user_id' => $invitation->accepted_user_id === null ? null : (int) $invitation->accepted_user_id,
            'created_at' => $invitation->created_at?->toIso8601String(),
        ];
    }
}
