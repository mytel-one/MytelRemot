<!DOCTYPE html>
@php($rdTheme = auth()->user()?->themePreference() ?? 'dark')
@php($mytelDir = \App\Support\Locale::direction(app()->getLocale()))
{{-- `lang` stays the first attribute and the two theme attributes stay next to
     each other: tests and the pre-paint theme script read them in that order.
     The next two are what a copy button says in the language of the page. The
     last is the short hint of a search field whose whole hint does not fit. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $mytelDir }}" data-bs-theme="{{ $rdTheme === 'light' ? 'light' : 'dark' }}" data-rd-theme-pref="{{ $rdTheme }}" data-rd-sidebar="expanded" data-rd-copied="{{ __('common.copied') }}" data-rd-copy-failed="{{ __('common.copy_failed') }}" data-rd-search-short="{{ __('common.search_short') }}">
<head>
    <meta charset="utf-8"/>
    <title>{{ $__env->yieldContent('title', __('common.console')) }} | {{ \App\Support\ProductName::for() }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ __('mytel_ui.meta_description', ['product' => \App\Support\ProductName::for()]) }}">
    {{-- What a messenger or a social network shows when the address of a page is
         shared: the product and one line on what it is. --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ \App\Support\ProductName::for() }}">
    <meta property="og:title" content="{{ $__env->yieldContent('title', __('common.console')) }} | {{ \App\Support\ProductName::for() }}">
    <meta property="og:description" content="{{ __('mytel_ui.meta_description', ['product' => \App\Support\ProductName::for()]) }}">
    <meta name="application-name" content="{{ \App\Support\ProductName::for() }}">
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
                                <h1 class="rd-page-title">@yield('title')</h1>
                                <div class="rd-page-crumbs">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item"><a href="{{ route('overview') }}">{{ __('mytel_ui.nav_home', ['product' => \App\Support\ProductName::for()]) }}</a></li>
                                        {{-- The section is a name, not a place: it is written as
                                             text, where it used to be a link that led nowhere. --}}
                                        @hasSection('subtitle')
                                            <li class="breadcrumb-item">@yield('subtitle')</li>
                                        @endif
                                        <li class="breadcrumb-item active">@yield('title')</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Why the visitor landed here: a page they may not open sent them
                         back. Without this line the bounce was silent. --}}
                    @if (session('denied'))
                        <div class="alert alert-warning" role="alert">
                            <i class="ri-error-warning-line me-1" aria-hidden="true"></i>{{ session('denied') }}
                        </div>
                    @endif

                    @yield('content')

                </div>
                {{-- The foot of every page: the line of the brand and the address of the
                     site. It is also the one thing a printed page keeps of the brand: the
                     print sheet hides the side menu, the top bar and the head of the page. --}}
                @if (trim((string) config('brand.vendor')) !== '')
                    <footer class="mytel-page-foot">
                        @include('layouts.partials.copyright')
                        @include('layouts.partials.site-link')
                    </footer>
                @endif
            </div>
        </div>

    </div>

    @include('layouts.partials.confirm-modal')
    @include('layouts.partials.about-modal')

    <script src="{{ \App\Support\Asset::url('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ \App\Support\Asset::url('assets/js/shell.js') }}"></script>
    <script src="{{ \App\Support\Asset::url('assets/js/cortendesk.js') }}"></script>

    @stack('scripts')
</body>
</html>
