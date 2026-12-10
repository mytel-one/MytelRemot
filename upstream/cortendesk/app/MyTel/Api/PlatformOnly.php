<?php

namespace App\MyTel\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The organizations themselves, on the API, to whom the web console shows them:
 * to a platform administrator and to nobody else (the /organizations page is
 * gated the same way; an organization-bound account works on its departments).
 *
 * Runs after api-token-can, so the token's use is on record before the refusal,
 * and before any organization is looked up: the answer does not depend on
 * whether an organization of that id exists.
 */
final class PlatformOnly
{
    public static function message(): string
    {
        return 'Only a platform administrator may work with organizations.';
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! TenantApi::isPlatform($request)) {
            return Envelope::error(403, self::message());
        }

        return $next($request);
    }
}
