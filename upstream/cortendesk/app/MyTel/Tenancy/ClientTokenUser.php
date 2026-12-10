<?php

namespace App\MyTel\Tenancy;

use App\Models\ClientToken;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The user behind a RustDesk client bearer, for requests that carry one without the
 * `auth:client` middleware (heartbeat and sysinfo are tokenless by contract).
 *
 * Mirrors the guard in AppServiceProvider — same lookup, same validity and active
 * checks — without its side effects: nothing is written for a token that only named
 * an organization, and no guard state is left behind between requests.
 */
final class ClientTokenUser
{
    public static function fromRequest(Request $request): ?User
    {
        $bearer = $request->bearerToken();

        if ($bearer === null || $bearer === '') {
            return null;
        }

        // Client tokens are stored hashed; findValid compares the hash.
        $token = ClientToken::findValid($bearer);

        if (! $token instanceof ClientToken) {
            return null;
        }

        $user = $token->user;

        return $user instanceof User && $user->is_active ? $user : null;
    }

    /**
     * The organization of the account that most recently signed in from the given device
     * and still holds a valid token; null when there is none or it is a platform account.
     * A device may register before the client that signed in from it ever sends a bearer.
     */
    public static function organizationForDevice(string $rustdeskId): ?int
    {
        $token = ClientToken::query()
            ->where('device_id', $rustdeskId)
            ->whereNotNull('user_id')
            ->latest('id')
            ->first();

        if (! $token instanceof ClientToken || ! $token->isValid()) {
            return null;
        }

        $user = $token->user;

        if (! $user instanceof User || ! $user->is_active || $user->organization_id === null) {
            return null;
        }

        return (int) $user->organization_id;
    }
}
