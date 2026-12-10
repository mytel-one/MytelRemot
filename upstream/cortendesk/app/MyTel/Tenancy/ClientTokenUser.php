<?php

namespace App\MyTel\Tenancy;

use App\Http\Controllers\Api\SyncController;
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
     *
     * A token belongs to the machine it was issued to as much as to the device id. A client
     * names its own id at sign-in, so the account of one organization can hold a token for
     * the id of another organization's device without ever having sat at that machine: when
     * both the token and the registration carry a uuid and the two disagree, the token was
     * issued to another machine and does not decide (DEF-010).
     */
    public static function organizationForDevice(string $rustdeskId, string $uuid = ''): ?int
    {
        $account = self::signedInAccount($rustdeskId, $uuid);

        return $account === null || $account->organization_id === null
            ? null
            : (int) $account->organization_id;
    }

    /**
     * The active account behind the most recent valid client token issued from the given
     * device id, or null. $uuid, when given, skips every token issued to another machine.
     */
    public static function signedInAccount(string $rustdeskId, string $uuid = ''): ?User
    {
        $tokens = ClientToken::query()
            ->where('device_id', $rustdeskId)
            ->whereNotNull('user_id')
            ->latest('id')
            ->get();

        foreach ($tokens as $token) {
            if (! $token->isValid()) {
                continue;
            }

            $recorded = (string) $token->device_uuid;

            if ($uuid !== '' && $recorded !== '' && ! SyncController::uuidMatches($recorded, $uuid)) {
                continue;
            }

            $user = $token->user;

            if ($user instanceof User && $user->is_active) {
                return $user;
            }
        }

        return null;
    }
}
