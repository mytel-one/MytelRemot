<?php

/*
|--------------------------------------------------------------------------
| Error pages
|--------------------------------------------------------------------------
| The page a person sees when an address leads nowhere, a page is not allowed,
| a form grew old, a request came too often, the console failed or is down.
| One line to name it, one line to say what to do. The key is the status code.
*/

return [

    'head_403' => 'Not allowed',
    'text_403' => 'Your account is not allowed to open this page.',

    'head_404' => 'Page not found',
    'text_404' => 'This address does not lead to a page of the console. The page may have moved, or the address may be mistyped.',

    'head_405' => 'Request not allowed',
    'text_405' => 'This address does not take that kind of request.',

    'head_410' => 'Gone',
    'text_410' => 'This page was removed and does not come back.',

    'head_419' => 'The page grew old',
    'text_419' => 'The form was open for too long, or the session was signed out. Go back and open it again.',

    'head_429' => 'Too many requests',
    'text_429' => 'Wait a moment and try again.',

    'head_500' => 'Something went wrong',
    'text_500' => 'The console ran into an error while answering. Try again in a moment; if it stays, the log of the server says why.',

    'head_503' => 'Back in a moment',
    'text_503' => 'The console is being worked on and answers again shortly.',

    'to_overview' => 'Go to the overview',
    'go_back' => 'Go back',
    'previous' => 'Previous page',

];
