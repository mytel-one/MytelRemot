<!DOCTYPE html>
@php($mytelDir = \App\Support\Locale::direction(app()->getLocale()))
{{-- The signed-out pages follow the theme this browser last used (theme-init.js),
     and offer the switch in their corner as the console does. `lang` stays the
     first attribute. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $mytelDir }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8"/>
    <title>{{ $__env->yieldContent('title', __('common.sign_in')) }} | {{ \App\Support\ProductName::for() }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- What a messenger or a social network shows when the address of a page is
         shared: the product and one line on what it is. --}}
    <meta name="description" content="{{ __('mytel_ui.meta_description', ['product' => \App\Support\ProductName::for()]) }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ \App\Support\ProductName::for() }}">
    <meta property="og:title" content="{{ $__env->yieldContent('title', __('common.sign_in')) }} | {{ \App\Support\ProductName::for() }}">
    <meta property="og:description" content="{{ __('mytel_ui.meta_description', ['product' => \App\Support\ProductName::for()]) }}">
    <meta name="application-name" content="{{ \App\Support\ProductName::for() }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020914" data-mytel-theme>

    <link rel="shortcut icon" href="{{ \App\Support\Asset::url('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ \App\Support\Asset::url('assets/images/brand/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\Asset::url('assets/images/brand/apple-touch-icon.png') }}">

    <script src="{{ \App\Support\Asset::url('assets/js/theme-init.js') }}"></script>
    <link href="{{ \App\Support\Asset::url('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ \App\Support\Asset::url('assets/vendor/remixicon/remixicon.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ \App\Support\Asset::url('assets/css/spacing.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ \App\Support\Asset::url('assets/css/shell.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ \App\Support\Asset::url('assets/css/cortendesk.css') }}" rel="stylesheet" type="text/css"/>

    <!-- MyTel Remote design system: tokens, brand fonts, theme, right-to-left overlay -->
    <link href="{{ \App\Support\Asset::url('assets/css/mytel-tokens.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ \App\Support\Asset::url('assets/css/mytel-fonts.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ \App\Support\Asset::url('assets/css/mytel.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ \App\Support\Asset::url('assets/css/mytel-rtl.css') }}" rel="stylesheet" type="text/css"/>
</head>

<body class="rd-auth-bg mytel-auth-body position-relative">

    {{-- From the tablet width up the tools sit in the top corner; on a phone they
         stand in the row of the lock-up (inside the stage below). --}}
    <div class="position-absolute top-0 end-0 p-3 d-none d-lg-block rd-auth-tools">
        @include('layouts.partials.auth-tools')
    </div>

    <main class="mytel-auth">
        {{-- The brand's own stage: the mark, a promise, three facts. --}}
        <aside class="mytel-auth-hero">
            @include('layouts.partials.brand', ['url' => url('/'), 'size' => 'lg'])

            <div class="mytel-auth-copy">
                {{-- The slogan is a promise, not the title of a page: every page
                     names its own in the card, at every width (the stage is hidden
                     on a phone), so that each has exactly one heading of the first
                     level. --}}
                <p class="mytel-auth-hero-title">{{ __('mytel_ui.auth_headline') }}</p>
                <p>{{ __('mytel_ui.auth_subline') }}</p>
                <ul class="mytel-auth-points">
                    <li>
                        <i class="ri-links-line" aria-hidden="true"></i>
                        <span>{{ __('mytel_ui.auth_point_connect') }}</span>
                    </li>
                    <li>
                        <i class="ri-computer-line" aria-hidden="true"></i>
                        <span>{{ __('mytel_ui.auth_point_organise') }}</span>
                    </li>
                    <li>
                        <i class="ri-shield-check-line" aria-hidden="true"></i>
                        <span>{{ __('mytel_ui.auth_point_audit') }}</span>
                    </li>
                </ul>
            </div>

            {{-- A year in a line of text is not a count: it takes Persian digits and no
                 mark of the thousands (docs/LOCALIZATION.md). The vendor leads to the
                 site of the vendor. --}}
            @include('layouts.partials.copyright', ['class' => 'mytel-auth-foot'])
        </aside>

        <section class="mytel-auth-stage">
            {{-- One row on a phone, as the top bar of the console: the lock-up at the
                 start, the language and the theme at the end. --}}
            <div class="mytel-auth-mobile-brand">
                @include('layouts.partials.brand', ['url' => url('/')])

                <div class="d-lg-none">
                    @include('layouts.partials.auth-tools')
                </div>
            </div>

            <div class="mytel-auth-col">
                @yield('content')

                {{-- On a phone the hero, with its line of the brand, is not shown: the
                     line stands under the card instead, so that every signed-out page
                     names the vendor and leads to its site at every width. --}}
                <div class="d-lg-none mytel-auth-stage-foot">
                    @include('layouts.partials.copyright')
                </div>
            </div>
        </section>
    </main>

    <script src="{{ \App\Support\Asset::url('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ \App\Support\Asset::url('assets/js/shell.js') }}"></script>
</body>
</html>
