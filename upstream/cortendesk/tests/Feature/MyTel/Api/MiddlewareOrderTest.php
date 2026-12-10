<?php

/*
|--------------------------------------------------------------------------
| API-004 — the middleware of /api/v1 run in one order, however the router sorts them
|--------------------------------------------------------------------------
|
| Every refusal leaves in one envelope, and no row is looked up before the
| token's permission was checked, only because the middleware of /api/v1 run
| in the order routes/api.php writes out. That must not rest on the router's
| priority list: once the routes are cached (`route:cache`, which the image
| runs on every start) the list is the framework's default, and that one
| moves its Authenticate, ThrottleRequests and SubstituteBindings ahead of
| every other middleware of a route. So none of the three is on these routes,
| and the stack must read the same by the default list, by no list at all and
| by whatever list the router holds.
|
| One letter for each middleware of the stack, so that the order can be read:
|
|   E JsonErrors   A ApiAuth   T ApiThrottle   B JsonObjectBody
|   C api-token-can   P PlatformOnly   W TenantWrite (writes but /tokens)   R ApiBindings (the row lookup)
|
| and "?" for anything else, which is what the test fails on when one of the
| framework's three comes back onto a route.
*/

use App\Http\Middleware\ApiTokenCan;
use App\MyTel\Api\ApiAuth;
use App\MyTel\Api\ApiBindings;
use App\MyTel\Api\ApiThrottle;
use App\MyTel\Api\JsonErrors;
use App\MyTel\Api\JsonObjectBody;
use App\MyTel\Api\PlatformOnly;
use App\MyTel\Api\TenantWrite;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Tests\Feature\MyTel\Api\ApiWorld;

function apiMiddlewareLetter(string $middleware): string
{
    return [
        JsonErrors::class => 'E',
        ApiAuth::class => 'A',
        ApiThrottle::class => 'T',
        JsonObjectBody::class => 'B',
        ApiTokenCan::class => 'C',
        PlatformOnly::class => 'P',
        TenantWrite::class => 'W',
        ApiBindings::class => 'R',
    ][explode(':', $middleware)[0]] ?? '?';
}

it('runs the middleware of every route of /api/v1 in one order, however the router sorts them', function () {
    $router = app('router');
    $held = $router->middlewarePriority;

    // The framework's default list: what an application has that sets none, and so a cached one.
    $default = [
        HandlePrecognitiveRequests::class,
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        AuthenticatesRequests::class,
        ThrottleRequests::class,
        ThrottleRequestsWithRedis::class,
        AuthenticatesSessions::class,
        SubstituteBindings::class,
        Authorize::class,
    ];

    $permissions = [];

    foreach (ApiWorld::routes() as [$method, $path, $permission]) {
        $permissions["$method $path"] = $permission;
    }

    $platformOnly = [];

    foreach (ApiWorld::call($this, 'GET', '/api/v1')->json('data.resources') as $resource) {
        $platformOnly[$resource['name']] = (bool) $resource['platform_only'];
    }

    $stacks = [];

    foreach (['default' => $default, 'none' => [], 'held' => $held] as $list => $priority) {
        $router->middlewarePriority = $priority;

        foreach (Route::getRoutes() as $route) {
            $path = '/'.ltrim($route->uri(), '/');

            foreach ($route->methods() as $method) {
                if (array_key_exists("$method $path", $permissions)) {
                    $stacks["$method $path"][$list] = $router->gatherRouteMiddleware($route);
                }
            }
        }
    }

    $router->middlewarePriority = $held;

    expect($stacks)->toHaveCount(count($permissions))->and(array_keys($stacks))->toEqualCanonicalizing(array_keys($permissions));

    foreach ($stacks as $name => $sorted) {
        [$method, $path] = explode(' ', $name);
        $letters = implode('', array_map(apiMiddlewareLetter(...), $sorted['default']));

        // The directory takes no token; every other route the same four first.
        $expected = $path === '/api/v1'
            ? 'ET'
            : 'EATB'.($permissions[$name] === null ? '' : 'C').($platformOnly[explode('/', $path)[3]] ? 'P' : '');

        // The write gate is on every route that writes, but on the caller's own tokens.
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && $path !== '/api/v1/tokens'
            && ! str_starts_with($path, '/api/v1/tokens/')) {
            $expected .= 'W';
        }

        if (str_contains($path, '{')) {
            $expected .= 'R';
        }

        expect($sorted['none'])->toBe($sorted['default'], "$name, sorted by no priority list")
            ->and($sorted['held'])->toBe($sorted['default'], "$name, sorted by the router's list")
            ->and($letters)->toBe($expected, "$name: the order of its middleware");
    }
});
