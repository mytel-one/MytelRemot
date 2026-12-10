<?php

namespace App\MyTel\Api;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The token check of /api/v1: what `auth:api-token` does, for the one guard
 * the API has.
 *
 * It is a middleware of the API's own and not the framework's Authenticate
 * because the router moves Authenticate, the throttle and SubstituteBindings
 * ahead of any other middleware of a route whenever it sorts by its default
 * list (routes/api.php says why that must not happen here). A request that
 * carries no valid token is answered 401 whatever else is wrong with it.
 */
final class ApiAuth
{
    public function __construct(private Auth $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->auth->guard('api-token')->check()) {
            throw new AuthenticationException('Unauthenticated.', ['api-token']);
        }

        // The tenant scope and $request->user() read the default guard from here on.
        $this->auth->shouldUse('api-token');

        return $next($request);
    }
}
