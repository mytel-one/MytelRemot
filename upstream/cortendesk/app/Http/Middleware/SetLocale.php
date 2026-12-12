<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Locale;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the console language: the signed-in user's saved choice, else the
 * language-menu choice kept in the session, else the browser's Accept-Language, else APP_LOCALE. Anything not in User::LOCALES
 * is ignored, so a stale or hand-edited value falls back to English.
 *
 * The text direction of that language is shared with every view as $direction,
 * for the layouts' <html dir> attribute.
 *
 * The two steps are separate because an error page needs them without the
 * middleware: a request that found no route runs none of them (App\Support\ErrorPage).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        self::apply(self::resolve($request));

        return $next($request);
    }

    /** The language of a request: signed-in choice, menu choice, browser, then the application's. */
    public static function resolve(Request $request): string
    {
        $supported = array_keys(User::LOCALES);
        // Signed-in choice, then the one picked in the language menu before
        // signing in, then the browser, then APP_LOCALE. Without a session there
        // is neither of the first two.
        $candidates = [
            $request->hasSession() ? $request->user()?->locale : null,
            $request->hasSession() ? $request->session()->get('locale') : null,
        ];

        // getPreferredLanguage() answers with the first entry when nothing in
        // Accept-Language matches (or there is no header), so APP_LOCALE goes
        // first to be that answer.
        $default = in_array(config('app.locale'), $supported, true) ? config('app.locale') : 'en';
        $ordered = array_values(array_unique([$default, ...$supported]));

        return collect($candidates)->first(fn ($code) => in_array($code, $supported, true))
            ?? ($request->getPreferredLanguage($ordered) ?: $default);
    }

    /** Makes the application, the dates and the views speak that language. */
    public static function apply(string $locale): void
    {
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        view()->share('direction', Locale::direction($locale));
    }
}
