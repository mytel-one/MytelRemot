<!DOCTYPE html>
@php($mytelDir = \App\Support\Locale::direction(app()->getLocale()))
{{-- The signed-out pages are always the brand's dark look, whichever theme a
     signed-in user prefers. `lang` stays the first attribute. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $mytelDir }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8"/>
    <title>{{ $__env->yieldContent('title', __('common.sign_in')) }} | {{ config('brand.name') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

    <div class="position-absolute top-0 end-0 p-3 dropdown" style="z-index: 5;">
        @include('layouts.partials.language-menu', ['toggleClass' => 'btn btn-sm btn-outline-secondary'])
    </div>

    <main class="mytel-auth">
        {{-- The brand's own stage: the mark, a promise, three facts. --}}
        <aside class="mytel-auth-hero">
            @include('layouts.partials.brand', ['url' => url('/'), 'size' => 'lg'])

            <div class="mytel-auth-copy">
                <h1>{{ __('mytel_ui.auth_headline') }}</h1>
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

            <p class="mytel-auth-foot">{{ __('mytel_ui.auth_footer', ['year' => now()->year, 'vendor' => config('brand.vendor')]) }}</p>
        </aside>

        <section class="mytel-auth-stage">
            <div class="mytel-auth-mobile-brand">
                @include('layouts.partials.brand', ['url' => url('/')])
            </div>

            <div class="mytel-auth-col">
                @yield('content')
            </div>
        </section>
    </main>

    <script src="{{ \App\Support\Asset::url('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ \App\Support\Asset::url('assets/js/shell.js') }}"></script>
</body>
</html>
