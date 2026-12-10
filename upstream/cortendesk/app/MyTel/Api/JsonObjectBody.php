<?php

namespace App\MyTel\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A write whose JSON body cannot be read as one object — malformed, a list
 * with something in it, a bare value — is a 400 before any route looks at
 * it. No body and `[]` (what a client sends for "no fields") are left to the
 * route. So is a POST that is not JSON at all: some routes take none, and a
 * form post is read by the framework as ever. A body that its method would
 * not read is refused instead of being dropped (JsonErrors::bodyProblem): on
 * PUT and PATCH under any content type but JSON and a form, on DELETE under
 * any but JSON.
 *
 * Sits behind the token check (ApiAuth), so a request without a valid token
 * is answered 401 whatever its body says.
 */
final class JsonObjectBody
{
    public function handle(Request $request, Closure $next): Response
    {
        return ($message = JsonErrors::bodyProblem($request)) === null
            ? $next($request)
            : Envelope::error(400, $message);
    }
}
