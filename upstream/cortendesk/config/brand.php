<?php

/*
|--------------------------------------------------------------------------
| MyTel Remote product identity
|--------------------------------------------------------------------------
| Single source of truth for the product name and the public links shown in
| the console. Views, e-mails and the update checker read this file; nothing
| hard-codes a product name. Self-hosted customers may override the name.
*/

return [

    'name' => env('MYTEL_REMOTE_PRODUCT_NAME', 'MyTel Remote'),

    // The name on a Persian page. The official product has an official Persian
    // name. A customer who sets the name above sets this one too, or leaves it
    // empty and Persian pages show the name above.
    'name_fa' => env(
        'MYTEL_REMOTE_PRODUCT_NAME_FA',
        env('MYTEL_REMOTE_PRODUCT_NAME') === null ? 'مای‌تل ریموت' : '',
    ),

    'vendor' => env('MYTEL_REMOTE_VENDOR', 'MyTel.one'),

    'website' => env('MYTEL_REMOTE_WEBSITE', 'https://mytel.one'),

    // Official hosted service of the vendor. Empty for a self-hosted product
    // distribution means "no official service" and the link is not shown.
    'official_service' => env('MYTEL_REMOTE_OFFICIAL_SERVICE', ''),

    // Optional links; an empty value hides the link in the console.
    'support_url' => env('MYTEL_REMOTE_SUPPORT_URL', ''),
    'docs_url' => env('MYTEL_REMOTE_DOCS_URL', ''),

    'source_url' => env('MYTEL_REMOTE_SOURCE_URL', 'https://github.com/mytel-one/MytelRemot'),

    'releases_url' => env('MYTEL_REMOTE_RELEASES_URL', 'https://github.com/mytel-one/MytelRemot/releases'),

    // The version this installation runs. The installer writes it
    // (MYTEL_REMOTE_VERSION); it is empty on a development checkout. With it
    // the About box links to the source of exactly this version, as the AGPL
    // asks (section 13); without it, to the repository.
    'version' => env('MYTEL_REMOTE_VERSION', ''),

    'license' => 'AGPL-3.0',

    // The credit the AGPL-3.0 requires: the project this console derives from.
    // Configuration, not a translation: no language file names another product.
    'upstream_name' => 'CortenDesk',
    'upstream_url' => 'https://github.com/marcpope/cortendesk',
    'upstream_author' => 'Marc Pope',
    'upstream_author_url' => 'https://github.com/marcpope',

    // Outbound version check. Disabled by default: a self-hosted installation
    // must not depend on, or report to, the vendor's infrastructure.
    'update_check' => env('MYTEL_REMOTE_UPDATE_CHECK', false),

    'update_check_url' => env('MYTEL_REMOTE_UPDATE_CHECK_URL', 'https://raw.githubusercontent.com/mytel-one/MytelRemot/main/VERSION'),

];
