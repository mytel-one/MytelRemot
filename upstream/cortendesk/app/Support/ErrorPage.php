<?php

namespace App\Support;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The error pages of the console. The framework answers a page that does not
 * exist, a page a person may not open or a form whose token grew old with a
 * page of its own: plain, in English whatever the browser asks for, without the
 * brand. This one answers with a page of the brand, in the language of the
 * request and in the direction of that language.
 *
 * An answer that is not a page keeps what it is: the JSON of the API and of
 * the browser client's sign-in, the lines of the health probes, a redirect.
 * While the application is in debug mode a server error keeps the page with
 * the trace. A refusal that says why (ExplainedAbort) has its sentence in
 * place of the line of its status.
 */
final class ErrorPage
{
    /** The statuses that have a page. Every other answer keeps the one of the framework. */
    private const STATUSES = [403, 404, 405, 410, 419, 429, 500, 503];

    public static function wrap(Response $response, Request $request, ?Throwable $exception = null): Response
    {
        $status = $response->getStatusCode();

        if (! in_array($status, self::STATUSES, true) || ! self::isPage($request, $response)) {
            return $response;
        }

        if ($status >= 500 && config('app.debug')) {
            return $response;
        }

        // A request that found no route ran no middleware. The language is
        // chosen here: from the session when there is one, else from the browser.
        SetLocale::apply(SetLocale::resolve($request));

        return response()->view('errors.page', ['status' => $status, 'reason' => $exception instanceof ExplainedAbort ? $exception->sentence() : null], $status);
    }

    private static function isPage(Request $request, Response $response): bool
    {
        if ($request->expectsJson()
            || $request->is('api/*', 'livewire/*', 'health/*', 'up', '_debugbar/*', 'webclient/address-book-password')) {
            return false;
        }

        $type = (string) $response->headers->get('Content-Type', '');

        return $type === '' || str_contains($type, 'text/html');
    }
}
