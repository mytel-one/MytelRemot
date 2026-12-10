<!DOCTYPE html>
@php($rdTheme = auth()->user()?->themePreference() ?? 'dark')
@php($mytelDir = \App\Support\Locale::direction(app()->getLocale()))
{{-- `lang` stays the first attribute and the two theme attributes stay next to
     each other: tests and the pre-paint theme script read them in that order. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $mytelDir }}" data-bs-theme="{{ $rdTheme === 'light' ? 'light' : 'dark' }}" data-rd-theme-pref="{{ $rdTheme }}" data-rd-sidebar="expanded">
<head>
    <meta charset="utf-8"/>
    <title>{{ $__env->yieldContent('title', __('common.console')) }} | {{ config('brand.name') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ __('mytel_ui.meta_description', ['product' => config('brand.name')]) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $rdTheme === 'light' ? '#f2f6fb' : '#020914' }}" data-mytel-theme>

    <link rel="shortcut icon" href="{{ \App\Support\Asset::url('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ \App\Support\Asset::url('assets/images/brand/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\Asset::url('assets/images/brand/apple-touch-icon.png') }}">

    <!-- Theme + sidebar state before first paint (no flash) -->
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

<body>
    <div class="rd-app">

        @include('layouts.partials.topbar')

        @include('layouts.partials.sidebar')

        <div class="rd-main">
            <div class="rd-content">
                <div class="container-fluid">

                    <div class="row">
                        <div class="col-12">
                            {{-- Title first, path second: the reading order follows the
                                 direction, whichever direction the locale sets. --}}
                            <div class="rd-page-head">
                                <h4 class="rd-page-title">@yield('title')</h4>
                                <div class="rd-page-crumbs">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item"><a href="{{ route('overview') }}">{{ __('mytel_ui.nav_home', ['product' => config('brand.name')]) }}</a></li>
                                        @hasSection('subtitle')
                                            <li class="breadcrumb-item"><a href="javascript:void(0);">@yield('subtitle')</a></li>
                                        @endif
                                        <li class="breadcrumb-item active">@yield('title')</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>

                    @yield('content')

                </div>
            </div>
        </div>

    </div>

    @include('layouts.partials.about-modal')

    <script src="{{ \App\Support\Asset::url('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ \App\Support\Asset::url('assets/js/shell.js') }}"></script>
    <script src="{{ \App\Support\Asset::url('assets/js/cortendesk.js') }}"></script>

    @stack('scripts')
</body>
</html>
