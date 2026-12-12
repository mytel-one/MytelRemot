@php
    $rdUser = auth()->user();
    $rdRole = $rdUser?->is_admin ? __('common.administrator') : ($rdUser?->role?->displayName() ?? __('common.user'));
    // The quick-connect bar opens the built-in client. An installation that
    // points at an external client page has no ID parameter contract, so it
    // gets no bar.
    $mytelQuickConnect = (bool) config('cortendesk.native_webclient');
@endphp
<div class="rd-topbar">
    <div class="rd-topbar-inner container-fluid">
        <div class="d-flex align-items-center gap-lg-2 gap-1">

            {{-- Only shown while the sidebar is off-canvas (phones). --}}
            <div class="rd-topbar-logo">
                @include('layouts.partials.brand', ['url' => route('overview'), 'size' => 'sm'])
            </div>

            <button type="button" class="rd-menu-toggle" data-rd-toggle="sidebar" aria-label="{{ __('nav.toggle_menu') }}">
                <i class="ri-menu-2-fill"></i>
            </button>
        </div>

        <ul class="rd-topbar-menu d-flex align-items-center">

            {{-- Reachable at every width: the one screen size where someone is
                 most likely to be outdoors and want the light palette. --}}
            <li>
                <div class="nav-link rd-topbar-btn rd-theme-toggle" data-rd-toggle="theme" data-bs-toggle="tooltip" data-bs-placement="bottom" title="{{ __('nav.theme_mode') }}">
                    <i class="ri-moon-line"></i>
                </div>
            </li>

            <li class="dropdown">
                @include('layouts.partials.language-menu')
            </li>

            <li class="d-none d-md-inline-block">
                <a class="nav-link rd-topbar-btn" href="#" data-rd-toggle="fullscreen" data-bs-toggle="tooltip" data-bs-placement="bottom" title="{{ __('nav.full_screen') }}">
                    <i class="ri-fullscreen-line"></i>
                </a>
            </li>

            <li class="dropdown">
                <a class="nav-link dropdown-toggle rd-no-caret rd-user-chip" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                    <span>
                        <span class="rd-avatar rd-tone-accent">
                            {{ strtoupper(substr($rdUser->username ?? 'A', 0, 1)) }}
                        </span>
                    </span>
                    <span class="d-lg-flex flex-column d-none rd-topbar-identity">
                        <h5 class="rd-topbar-name">{{ $rdUser?->displayName() }}</h5>
                        <h6 class="rd-topbar-role">{{ $rdRole }}</h6>
                    </span>
                </a>
                <div class="dropdown-menu dropdown-menu-end rd-dropdown-slide rd-profile-menu">
                    <div class="dropdown-header">
                        <h6 class="rd-menu-name text-truncate">{{ $rdUser?->displayName() }}</h6>
                        <span class="rd-menu-role">{{ $rdRole }}</span>
                    </div>

                    <a href="{{ route('account') }}" class="dropdown-item">
                        <i class="ri-account-circle-line"></i>
                        <span>{{ __('common.my_account') }}</span>
                    </a>

                    <a href="{{ route('account.two-factor') }}" class="dropdown-item">
                        <i class="ri-shield-keyhole-line"></i>
                        <span>{{ __('common.two_factor_authentication') }}</span>
                    </a>

                    <div class="dropdown-divider"></div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <i class="ri-logout-box-line"></i>
                            <span>{{ __('nav.logout') }}</span>
                        </button>
                    </form>
                </div>
            </li>
        </ul>

        @if ($mytelQuickConnect)
            {{-- Quick connect: a device ID and one click. It is a plain GET to
                 the client route, in the tab the client already uses. --}}
            <form class="mytel-quick" method="get" action="{{ route('webclient') }}" target="cortendesk-webclient" rel="noopener" role="search">
                <div class="mytel-quick-field">
                    {{-- A device is what the field asks for; the link of the chain stayed
                         here after the button took the mark of the Connect button. --}}
                    <i class="ri-device-line mytel-quick-icon" aria-hidden="true"></i>
                    <label class="visually-hidden" for="mytel-quick-id">{{ __('mytel_ui.nav_quick_connect') }}</label>
                    <input type="text" class="form-control" id="mytel-quick-id" name="id" dir="ltr" inputmode="numeric"
                           autocomplete="off" spellcheck="false" placeholder="{{ __('mytel_ui.nav_quick_connect_placeholder') }}"
                           title="{{ __('mytel_ui.nav_quick_connect_help') }}">
                </div>
                {{-- The same mark as the Connect button of a device's page: one action,
                     one icon. --}}
                <button type="submit" class="btn btn-primary" title="{{ __('mytel_ui.nav_quick_connect_help') }}">
                    <i class="ri-remote-control-line" aria-hidden="true"></i><span class="btn-start-label">{{ __('mytel_ui.nav_connect') }}</span>
                </button>
            </form>
        @endif
    </div>
</div>
