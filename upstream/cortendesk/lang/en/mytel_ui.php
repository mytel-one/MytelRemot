<?php

/*
|--------------------------------------------------------------------------
| MyTel Remote console strings
|--------------------------------------------------------------------------
| Text that the MyTel console theme adds to the screens it owns: the shell,
| the sign-in pages, the dashboard and the client page.
|
| The product name is never written here. It arrives as :product from
| config('brand.name'), so a customer who renames the product renames every
| screen at once. The one exception is the upstream credit in the About box,
| which the AGPL requires and which names the project this console derives
| from.
|
*/

return [

    'meta_description' => ':product — self-hosted remote desktop and support console',

    'nav_home' => 'Home',
    'nav_quick_connect' => 'Connect to a device',
    'nav_quick_connect_placeholder' => 'Device ID',
    'nav_quick_connect_help' => 'Opens the web client for this device ID in a new tab.',
    'nav_connect' => 'Connect',
    'nav_about' => 'About :product',
    'nav_release_status' => 'Release status',
    'nav_support' => 'Support',
    'nav_documentation' => 'Documentation',

    'about_tagline' => 'Self-hosted remote desktop and support, on infrastructure you control.',
    'about_source' => 'Source code',
    'about_releases' => 'Releases',
    'about_license_note' => ':product is free software under the GNU AGPL-3.0 license.',
    'about_credit' => 'Based on :upstream, © :year :author and contributors.',

    // The one place the upstream project is named: the credit the AGPL requires.
    'about_upstream' => 'CortenDesk',
    'about_upstream_url' => 'https://github.com/marcpope/cortendesk',
    'about_author' => 'Marc Pope',
    'about_author_url' => 'https://github.com/marcpope',

    'auth_headline' => 'Every device you support, from one console',
    'auth_subline' => 'Connect from the browser, organise devices and address books, and keep a record of every session — all on your own servers.',
    'auth_point_connect' => 'Connect to a device from the web client or the native app',
    'auth_point_organise' => 'Devices, groups and address books in one place',
    'auth_point_audit' => 'Connections, file transfers and alerts in the audit log',
    'auth_footer' => '© :year :vendor',

];
