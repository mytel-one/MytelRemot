<?php

namespace App\Http\Controllers\AdminApi;

use App\MyTel\Api\Envelope;
use App\MyTel\Api\PlatformOnly;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

/**
 * GET /api/v1 — the version and every resource the API offers, with its
 * endpoints (API-005). Read off the route table, so it cannot drift from what
 * the console serves: each endpoint carries the permission its route declares
 * (`<resource>:<level>` through api-token-can) or null when a valid token is
 * all it takes. Needs no token: it is a directory, and the version is public
 * through /api/version already.
 */
class IndexController extends AdminApiController
{
    public const PREFIX = '/api/v1';

    private const CAN = 'api-token-can:';

    /** The name the routes that answer "method not allowed" for /api/v1 carry (routes/api.php). */
    private const NOT_ALLOWED = 'api-v1-not-allowed:';

    public function index(): JsonResponse
    {
        $resources = [];

        foreach (Route::getRoutes() as $route) {
            // Every other method of a path the API serves is answered 405 by a route of its
            // own: those are not endpoints (routes/api.php).
            if (str_starts_with((string) $route->getName(), self::NOT_ALLOWED)) {
                continue;
            }

            $path = '/'.ltrim($route->uri(), '/');

            if (! str_starts_with($path, self::PREFIX.'/')) {
                continue;
            }

            $name = explode('/', substr($path, strlen(self::PREFIX) + 1))[0];
            $middleware = $route->gatherMiddleware();

            foreach ($route->methods() as $method) {
                if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }

                $resources[$name] ??= [
                    'name' => $name,
                    'platform_only' => in_array(PlatformOnly::class, $middleware, true),
                    'endpoints' => [],
                ];

                $resources[$name]['endpoints'][] = [
                    'method' => $method,
                    'path' => $path,
                    'permission' => self::permission($middleware),
                ];
            }
        }

        ksort($resources);

        return Envelope::ok([
            'version' => (string) config('cortendesk.api_version'),
            'resources' => array_values($resources),
        ]);
    }

    /** "user:rw" for the api-token-can the route declares, or null. @param  list<string>  $middleware */
    private static function permission(array $middleware): ?string
    {
        foreach ($middleware as $entry) {
            if (str_starts_with($entry, self::CAN)) {
                return str_replace(',', ':', substr($entry, strlen(self::CAN)));
            }
        }

        return null;
    }
}
