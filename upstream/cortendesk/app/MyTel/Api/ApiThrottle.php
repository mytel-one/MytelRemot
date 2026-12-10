<?php

namespace App\MyTel\Api;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * The request ceiling of /api/v1: the framework's throttle, with the limit
 * and the key it always had here (`throttle:120,1,admin-api` — 120 requests a
 * minute, counted per account once the token is known and per address before
 * it).
 *
 * It wraps the framework's middleware instead of extending it because the
 * router moves a throttle ahead of any other middleware of a route whenever
 * it sorts by its default list, and here the ceiling must sit inside
 * JsonErrors so that its 429 leaves in the envelope (routes/api.php).
 */
final class ApiThrottle
{
    public const MAX_ATTEMPTS = 120;

    public const DECAY_MINUTES = 1;

    public const PREFIX = 'admin-api';

    public function __construct(private RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        return (new ThrottleRequests($this->limiter))
            ->handle($request, $next, self::MAX_ATTEMPTS, self::DECAY_MINUTES, self::PREFIX);
    }
}
