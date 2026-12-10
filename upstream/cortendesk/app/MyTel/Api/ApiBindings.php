<?php

namespace App\MyTel\Api;

use Closure;
use Illuminate\Contracts\Routing\Registrar;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpFoundation\Response;

/**
 * The row lookup of /api/v1: what SubstituteBindings does — fills a route's
 * {parameter} from its model, or answers 404 when there is no such row.
 *
 * It wraps the framework's middleware instead of extending it, and is the
 * last middleware before the controller, because the router moves
 * SubstituteBindings ahead of any other middleware of a route whenever it
 * sorts by its default list: the row would be looked up before the token's
 * permission had been checked, and a token without the permission could tell
 * which ids exist by 404 against 403 (routes/api.php).
 */
final class ApiBindings
{
    public function __construct(private Registrar $router) {}

    public function handle(Request $request, Closure $next): Response
    {
        return (new SubstituteBindings($this->router))->handle($request, $next);
    }
}
