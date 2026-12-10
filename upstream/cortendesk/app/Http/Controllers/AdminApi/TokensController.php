<?php

namespace App\Http\Controllers\AdminApi;

use App\Models\ApiToken;
use App\Models\ConsoleAudit;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * An administrator's own automation tokens (API-003): list, create, revoke.
 * Only the tokens of the account that signed the request are reachable — the
 * lookup is through that account — so no token can reach or revoke another
 * account's.
 *
 * The plaintext of a new token is in the answer of create, once. It is never
 * stored (only its sha256 is, ApiToken::issue) and never logged: the audit
 * records name the token's id and name.
 */
class TokensController extends AdminApiController
{
    /** GET /api/v1/tokens — the caller's tokens, newest first. */
    public function index(Request $request): JsonResponse
    {
        return $this->paginate($request, $this->actor($request)->apiTokens()->orderByDesc('created_at')->orderByDesc('id'),
            fn (ApiToken $token) => $this->serialize($token));
    }

    /** POST /api/v1/tokens — the answer carries the token once. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'permissions' => ['sometimes', 'array', self::knownResources()],
            'permissions.*' => ['string', Rule::in(ApiToken::LEVELS)],
            'address_book_add' => ['sometimes', 'array', 'max:100'],
            'address_book_add.*' => ['integer'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $actor = $this->actor($request);
        $caller = $this->token($request);

        // A token minted through the API never holds more than the token that
        // asked, resource by resource. ApiToken::issue() then clamps it to what
        // the owner holds, as the console's token page does.
        $permissions = ApiToken::normalizePermissions($data['permissions'] ?? [], ApiToken::RESOURCES);

        foreach ($permissions as $resource => $level) {
            if (Permissions::rank($level) > Permissions::rank($caller->levelFor($resource))) {
                $permissions[$resource] = $caller->levelFor($resource);
            }
        }

        // The add-only grants of address books are capped the same way: a token
        // that may not change address books hands on only what it holds itself.
        // (ApiToken::issue() then keeps the books the owner manages.)
        $addBooks = array_map('intval', $data['address_book_add'] ?? []);

        if (! $caller->allows('address_book', 'rw')) {
            $addBooks = array_values(array_intersect($addBooks, array_map('intval', $caller->address_book_add ?? [])));
        }

        // A token that could do nothing is refused, as on the token page.
        if (! in_array('r', $permissions, true) && ! in_array('rw', $permissions, true)
            && ApiToken::clampAddBooks($actor, $addBooks) === []) {
            throw ValidationException::withMessages(['permissions' => 'Grant the token at least one permission.']);
        }

        [$token, $plain] = ApiToken::issue(
            $actor,
            $data['name'],
            $permissions,
            isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
            $addBooks,
        );

        ConsoleAudit::record('api-token.create', 'Created API token '.$token->name.' (API)', 'api_token', (string) $token->getKey());

        return $this->created($this->serialize($token) + ['token' => $plain], 'Token created.');
    }

    /** DELETE /api/v1/tokens/{id} — revoke one of the caller's tokens; the token this request used may be one of them. */
    public function destroy(Request $request): JsonResponse
    {
        $token = $this->actor($request)->apiTokens()->find($request->route('id'));

        if ($token === null) {
            abort(404);
        }

        $token->revoke();

        ConsoleAudit::record('api-token.revoke', 'Revoked API token '.$token->name.' (API)', 'api_token', (string) $token->getKey());

        return $this->ok($this->serialize($token), 'Token revoked.');
    }

    /** The keys of `permissions` are resources the API has. */
    private static function knownResources(): callable
    {
        return function (string $attribute, mixed $value, callable $fail): void {
            $unknown = array_diff(array_keys((array) $value), ApiToken::RESOURCES);

            if ($unknown !== []) {
                $fail('Unknown resource: '.implode(', ', $unknown).'.');
            }
        };
    }

    /** Never the hash, and never the plaintext: only create carries it, once. @return array<string, mixed> */
    private function serialize(ApiToken $token): array
    {
        return [
            'id' => $token->id,
            'name' => $token->name,
            'token_prefix' => $token->token_prefix,
            'permissions' => $token->permissions,
            'address_book_add' => array_map('intval', $token->address_book_add ?? []),
            'status' => $token->status(),
            'created_at' => $token->created_at?->toIso8601String(),
            'last_used_at' => $token->last_used_at?->toIso8601String(),
            'expires_at' => $token->expires_at?->toIso8601String(),
            'revoked_at' => $token->revoked_at?->toIso8601String(),
        ];
    }
}
