<?php

namespace App\MyTel\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An account that is held to nothing — of no organization, where several are
 * installed — may write no tenant row (ADR-006). It lists none: the tenant
 * scope sees to that. The writes needed a gate of their own, because the
 * tenant hook does not refuse them: it files a row that nobody filed where the
 * account stands, and that is nowhere — a user group, a device group or an
 * address book went in with no organization, outside every organization, where
 * an account's scope would never find it again. An account of the API is
 * better held to one rule: what it cannot read, it cannot write.
 *
 * The answer is 422 on organization_id, the one the resources that name the
 * organization already gave, and it is given before any row is looked up: on
 * every id alike, so it does not tell what exists.
 *
 * It runs after api-token-can and PlatformOnly, so that the token's use is on
 * record before the refusal and `organizations` keep their one answer (403), and
 * before ApiBindings, the row lookup. It is on every write route of /api/v1
 * but the caller's own tokens, which are not tenant rows (routes/api.php).
 */
final class TenantWrite
{
    public function handle(Request $request, Closure $next): Response
    {
        TenantApi::assertMayWrite($request);

        return $next($request);
    }
}
