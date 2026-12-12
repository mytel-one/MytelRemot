<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

/**
 * A visitor who asks for a page that needs an account is sent to the sign-in
 * page, as before, and the sign-in card then says why: without the line the
 * visitor landed on a form that gave no reason. The page asked for is kept as
 * the place to go on to after signing in. A request that expects JSON keeps the
 * answer of the framework.
 */
class RedirectGuestsWithNotice extends Middleware
{
    protected function unauthenticated($request, array $guards)
    {
        if ($request->expectsJson()) {
            parent::unauthenticated($request, $guards);

            return;
        }

        if ($request->hasSession()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        // This runs before the middleware that picks the language: the line is
        // written in the language of the request, or a Persian visitor would read it
        // in English.
        SetLocale::apply(SetLocale::resolve($request));

        redirect()->route('login')->with('notice', __('auth.sign_in_to_continue'))->throwResponse();
    }
}
