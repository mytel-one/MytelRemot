<?php

namespace App\MyTel\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One error shape for every route of /api/v1 (API-004).
 *
 * The framework's routing pipeline turns an exception into an answer in the
 * middleware it was raised in — a request without a valid token (401), a
 * refused action (403), a row that the caller may not see or that does not
 * exist (404), a payload that fails validation (422), the request ceiling
 * (429) — and passes that answer back out. This middleware is the first of
 * the v1 group and nothing on those routes runs outside it (routes/api.php),
 * so every one of those answers passes through here on its way out, and each
 * is folded into the Envelope. A 404 never says which model it was: "No query
 * results for model [App\Models\User] 12" is an internal, and to an
 * organization-bound account it would tell that the row exists elsewhere.
 *
 * An answer that is already in the envelope, and a failure of the console
 * itself (5xx), are left as they are. The headers of the request ceiling are
 * kept: a client that is told to wait is told for how long.
 */
final class JsonErrors
{
    /** What an error of that status says when the framework's own words are internal or empty. */
    private const MESSAGE = [
        400 => 'The request body must be one JSON object.',
        401 => 'Unauthenticated.',
        403 => 'This action is unauthorized.',
        404 => 'Not found.',
        405 => 'Method not allowed.',
        429 => 'Too Many Attempts.',
    ];

    /** What a body is told when it came under a content type its method does not read. */
    private const NOT_JSON = 'Send the body as JSON, with Content-Type: application/json.';

    /** The only headers of a refused answer that a client acts on. */
    private const CARRY = ['Allow', 'Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'X-RateLimit-Reset'];

    public function handle(Request $request, Closure $next): Response
    {
        return self::fold($next($request));
    }

    /**
     * Why the body of a write cannot be read, or null when it can
     * (JsonObjectBody answers the 400).
     *
     * The framework reads a body as fields only when its content type says
     * JSON — or a form, which it parses itself. Under any other content type
     * the fields are dropped on the floor: an update answers success and
     * changes nothing, and a device is deleted for good without the
     * address-book cleanup it asked for. So a body is refused when its method
     * would not read it.
     *
     * DELETE is held the tightest: only JSON is read there, one object, and
     * anything else is refused. Its body names a row to take out or a cleanup
     * to do first, and nothing it asks for can be taken back. PUT and PATCH
     * refuse everything but JSON and a form. POST is as it ever was: some
     * routes take no body, and a form post is read as a form post.
     */
    public static function bodyProblem(Request $request): ?string
    {
        $method = $request->method();

        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return null;
        }

        $body = trim((string) $request->getContent());

        if ($body === '') {
            return null;
        }

        if (! $request->isJson()) {
            if ($method === 'POST' || ($method !== 'DELETE' && self::isForm($request))) {
                return null;
            }

            return self::NOT_JSON;
        }

        return self::objectProblem($body);
    }

    /** A content type the framework reads as a form. */
    private static function isForm(Request $request): bool
    {
        $type = strtolower((string) $request->header('Content-Type'));

        return str_starts_with($type, 'application/x-www-form-urlencoded') || str_starts_with($type, 'multipart/form-data');
    }

    private static function objectProblem(string $body): ?string
    {
        try {
            $decoded = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::MESSAGE[400];
        }

        // `[]` is what clients send for "no fields" (Laravel's own postJson() among them):
        // an object with none, and so the route's validation says what is missing.
        return $decoded instanceof \stdClass || $decoded === [] ? null : self::MESSAGE[400];
    }

    /** @param  array<string, mixed>  $body */
    public static function fold(Response $response): Response
    {
        $status = $response->getStatusCode();

        if ($status < 400 || $status >= 500 || ! str_contains((string) $response->headers->get('Content-Type'), 'json')) {
            return $response;
        }

        $body = json_decode((string) $response->getContent(), true);

        // Already in the envelope.
        if (! is_array($body) || array_key_exists('code', $body)) {
            return $response;
        }

        $message = (string) ($body['message'] ?? '');
        // 404 and 405 name a model or a route: replaced. Anything else keeps what it said.
        $message = isset(self::MESSAGE[$status]) && ($status === 404 || $status === 405 || trim($message) === '')
            ? self::MESSAGE[$status]
            : (trim($message) !== '' ? $message : 'Request failed.');

        $errors = isset($body['errors']) && is_array($body['errors']) ? $body['errors'] : [];
        $headers = [];

        foreach (self::CARRY as $name) {
            if ($response->headers->has($name)) {
                $headers[$name] = $response->headers->get($name);
            }
        }

        return Envelope::error($status, $message, $errors, $headers);
    }
}
