<?php

namespace App\Http\Middleware;

use App\MyTel\Tenancy\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fix the tenant for a request before any tenant-owned query runs (ADR-006).
 *
 * The organization filter itself does not depend on this middleware — it reads the
 * signed-in account on every query — so the upstream routes are isolated whether or not
 * they carry it. What it adds is one decision up front: the account is resolved now
 * rather than inside some later query, and an account of a disabled organization is
 * turned away at the door. It belongs after `auth`.
 */
class SetTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Tenant::current();
        $tenant->user();

        $organization = $tenant->organization();

        if ($organization !== null && ! $organization->is_active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('mytel.error_organization_disabled')], 403);
            }

            return redirect()->route('overview')->with('denied', __('mytel.error_organization_disabled'));
        }

        return $next($request);
    }
}
