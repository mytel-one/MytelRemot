@php
    // Delegated roles (PLAN D4). consoleAllows() returns true for
    // is_admin and, for a user with no role, for exactly the areas a
    // non-admin could always reach — so this sidebar renders
    // identically on an install with no roles defined.
    $u = auth()->user();
    $canDevices = $u?->consoleAllows('device');
    $canAddressBooks = $u?->consoleAllows('address_book');
    $canGroups = $u?->consoleAllows('group');
    $canUsers = $u?->consoleAllows('user');
    $canStrategies = $u?->consoleAllows('strategy');
    $canAudit = $u?->consoleAllows('audit');
    $canAuditManage = $u?->consoleAllows('audit', 'rw');
    $canSettings = $u?->consoleAllows('setting');
    $canRoles = $u?->is_admin;
    // Release notes live wherever the product publishes them.
    $mytelReleaseUrl = static function (string $version): ?string {
        $base = (string) config('brand.releases_url');

        return $base === '' ? null : rtrim($base, '/') . '/tag/v' . $version;
    };
@endphp
<div class="rd-sidebar">

    {{-- One lock-up for the wide sidebar, one icon-only for the condensed rail.
         The brand partial is itself the link, so nothing wraps it. --}}
    <div class="rd-sidebar-logo">
        @include('layouts.partials.brand', ['url' => route('overview'), 'class' => 'rd-logo-lg'])
        @include('layouts.partials.brand', ['url' => route('overview'), 'size' => 'sm', 'class' => 'rd-logo-sm mytel-brand-icon-only'])
    </div>

    <div class="rd-sidebar-close" data-rd-dismiss="sidebar" role="button" aria-label="{{ __('nav.close_menu') }}">
        <i class="ri-close-fill align-middle"></i>
    </div>

    <div class="rd-sidebar-scroll">

        <ul class="rd-nav">

            <li class="rd-nav-item {{ request()->routeIs('overview') ? 'rd-current' : '' }}">
                <a href="{{ route('overview') }}" class="rd-nav-link {{ request()->routeIs('overview') ? 'active' : '' }}">
                    <i class="ri-home-4-line"></i>
                    <span> {{ __('common.overview') }} </span>
                </a>
            </li>

            @if ($canDevices || $canAddressBooks || $canGroups || $canUsers || $canStrategies || $canRoles)
                <li class="rd-nav-title">{{ __('common.manage') }}</li>
            @endif

            @if ($canDevices)
                <li class="rd-nav-item {{ request()->routeIs('devices') ? 'rd-current' : '' }}">
                    <a href="{{ route('devices') }}" class="rd-nav-link {{ request()->routeIs('devices') ? 'active' : '' }}">
                        <i class="ri-computer-line"></i>
                        <span> {{ __('common.devices') }} </span>
                    </a>
                </li>
            @endif

            @if ($canAddressBooks)
                <li class="rd-nav-item {{ request()->routeIs('address-books') ? 'rd-current' : '' }}">
                    <a href="{{ route('address-books') }}" class="rd-nav-link {{ request()->routeIs('address-books') ? 'active' : '' }}">
                        <i class="ri-contacts-book-2-line"></i>
                        <span> {{ __('common.address_books') }} </span>
                    </a>
                </li>
            @endif

            @if (config('cortendesk.native_webclient'))
                <li class="rd-nav-item">
                    <a href="{{ route('webclient') }}" target="cortendesk-webclient" rel="noopener" class="rd-nav-link">
                        <i class="ri-global-line"></i>
                        <span> {{ __('common.web_client') }} </span>
                    </a>
                </li>
            @elseif (config('cortendesk.webclient_url'))
                <li class="rd-nav-item">
                    <a href="{{ config('cortendesk.webclient_url') }}" target="_blank" rel="noopener" class="rd-nav-link">
                        <i class="ri-global-line"></i>
                        <span> {{ __('common.web_client') }} </span>
                    </a>
                </li>
            @endif

            {{-- Destinations that belong to another package (tenancy and the
                 like) add their entries here, without editing this file. --}}
            @if (view()->exists('layouts.partials.nav-mytel'))
                @include('layouts.partials.nav-mytel')
            @endif

            @if ($canGroups)
                <li class="rd-nav-item {{ request()->routeIs('groups') ? 'rd-current' : '' }}">
                    <a href="{{ route('groups') }}" class="rd-nav-link {{ request()->routeIs('groups') ? 'active' : '' }}">
                        <i class="ri-group-line"></i>
                        <span> {{ __('common.groups') }} </span>
                    </a>
                </li>
            @endif

            {{-- A page of one item (a user of the users) keeps the entry of its list
                 current, as the page of a device does for the devices. --}}
            @if ($canUsers)
                <li class="rd-nav-item {{ request()->routeIs('users', 'users.*') ? 'rd-current' : '' }}">
                    <a href="{{ route('users') }}" class="rd-nav-link {{ request()->routeIs('users', 'users.*') ? 'active' : '' }}">
                        <i class="ri-user-settings-line"></i>
                        <span> {{ __('common.users') }} </span>
                    </a>
                </li>
            @endif

            {{-- Roles are super-admin only: a delegated admin who could edit
                 roles could grant themselves anything (PLAN D4). --}}
            @if ($canRoles)
                <li class="rd-nav-item {{ request()->routeIs('roles') ? 'rd-current' : '' }}">
                    <a href="{{ route('roles') }}" class="rd-nav-link {{ request()->routeIs('roles') ? 'active' : '' }}">
                        <i class="ri-shield-user-line"></i>
                        <span> {{ __('common.roles') }} </span>
                    </a>
                </li>
            @endif

            @if ($canStrategies)
                <li class="rd-nav-item {{ request()->routeIs('strategies') ? 'rd-current' : '' }}">
                    <a href="{{ route('strategies') }}" class="rd-nav-link {{ request()->routeIs('strategies') ? 'active' : '' }}">
                        <i class="ri-equalizer-line"></i>
                        <span> {{ __('common.strategies') }} </span>
                    </a>
                </li>
            @endif

            @if ($canAudit)
                <li class="rd-nav-title">{{ __('nav.monitor') }}</li>

                <li class="rd-nav-item {{ request()->routeIs('logs.*') ? 'rd-current' : '' }}">
                    <a data-bs-toggle="collapse" href="#sidebarLogs" aria-expanded="{{ request()->routeIs('logs.*') ? 'true' : 'false' }}" aria-controls="sidebarLogs" class="rd-nav-link">
                        <i class="ri-file-list-3-line"></i>
                        <span> {{ __('common.logs') }} </span>
                        <span class="rd-nav-arrow"></span>
                    </a>
                    <div class="collapse {{ request()->routeIs('logs.*') ? 'show' : '' }}" id="sidebarLogs">
                        <ul class="rd-nav-sub">
                            <li class="{{ request()->routeIs('logs.connections') ? 'rd-current' : '' }}"><a href="{{ route('logs.connections') }}">{{ __('common.connections') }}</a></li>
                            <li class="{{ request()->routeIs('logs.file-transfers') ? 'rd-current' : '' }}"><a href="{{ route('logs.file-transfers') }}">{{ __('nav.file_transfers') }}</a></li>
                            <li class="{{ request()->routeIs('logs.alarms') ? 'rd-current' : '' }}"><a href="{{ route('logs.alarms') }}">{{ __('common.alarms') }}</a></li>
                            @if ($canAuditManage)
                                <li class="{{ request()->routeIs('logs.logins') ? 'rd-current' : '' }}"><a href="{{ route('logs.logins') }}">{{ __('nav.logins') }}</a></li>
                                <li class="{{ request()->routeIs('logs.console') ? 'rd-current' : '' }}"><a href="{{ route('logs.console') }}">{{ __('common.console') }}</a></li>
                            @endif
                        </ul>
                    </div>
                </li>
            @endif

            @if ($canSettings)
                <li class="rd-nav-title">{{ __('common.system') }}</li>

                <li class="rd-nav-item {{ request()->routeIs('settings') ? 'rd-current' : '' }}">
                    <a href="{{ route('settings') }}" class="rd-nav-link {{ request()->routeIs('settings') ? 'active' : '' }}">
                        <i class="ri-settings-3-line"></i>
                        <span> {{ __('common.settings') }} </span>
                    </a>
                </li>

                <li class="rd-nav-item {{ request()->routeIs('diagnostics*') ? 'rd-current' : '' }}">
                    <a href="{{ route('diagnostics') }}" class="rd-nav-link {{ request()->routeIs('diagnostics*') ? 'active' : '' }}">
                        <i class="ri-pulse-line"></i>
                        <span> {{ __('nav.diagnostics') }} </span>
                    </a>
                </li>

                <li class="rd-nav-item {{ request()->routeIs('client-downloads') ? 'rd-current' : '' }}">
                    <a href="{{ route('client-downloads') }}" class="rd-nav-link {{ request()->routeIs('client-downloads') ? 'active' : '' }}">
                        <i class="ri-download-cloud-line"></i>
                        <span> {{ __('common.client_downloads') }} </span>
                    </a>
                </li>

                {{-- Only when the operator has pointed at an installer builder of
                     their own. The upstream default service is never linked. --}}
                @php
                    $rdgenUrl = \App\Models\Setting::get('rdgen_url', '');
                @endphp
                @if ($rdgenUrl)
                    <li class="rd-nav-item">
                        <a href="{{ $rdgenUrl }}" target="_blank" rel="noopener" class="rd-nav-link">
                            <i class="ri-install-line"></i>
                            <span> {{ __('common.build_installers') }} </span>
                        </a>
                    </li>
                @endif
            @endif
        </ul>

    </div>

    {{-- The last box of the sidebar: who is signed in where the top bar shows
         the initial alone (phones), then the release status for whoever can
         act on it, then the operator's support links. --}}
    <div class="rd-sidebar-foot">
        <div class="mytel-drawer-user d-lg-none">
            <div class="mytel-drawer-identity">
                <span class="rd-avatar" aria-hidden="true">{{ strtoupper(substr($u?->username ?? 'A', 0, 1)) }}</span>
                <span class="mytel-drawer-id">
                    <span class="mytel-drawer-name">{{ $u?->displayName() }}</span>
                    <span class="mytel-drawer-role">{{ $u?->is_admin ? __('common.administrator') : ($u?->role?->displayName() ?? __('common.user')) }}</span>
                </span>
            </div>
            <div class="mytel-drawer-actions">
                <a href="{{ route('account') }}" class="mytel-drawer-link">
                    <i class="ri-account-circle-line" aria-hidden="true"></i><span>{{ __('common.my_account') }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="mytel-drawer-link">
                        <i class="ri-logout-box-line" aria-hidden="true"></i><span>{{ __('nav.logout') }}</span>
                    </button>
                </form>
            </div>
        </div>

        @if ($canSettings)
            @php
                $rdUpgrade = \App\Support\UpdateChecker::upgradeAvailable();
                // The console has no health probe of its own, so the status line
                // reports the one signal that is real, the release check, and
                // says so rather than claiming anything about the servers.
                $rdChecked = \App\Support\UpdateChecker::latestVersion() !== null;
            @endphp
            <div class="rd-sidebar-version">
                <button type="button" class="rd-sidebar-version-num" data-bs-toggle="modal" data-bs-target="#rd-about"
                        title="{{ __('mytel_ui.nav_about', ['product' => \App\Support\ProductName::for()]) }}">v{{ \App\Support\ProductVersion::current() }}</button>
                {{-- With the update check off there is nothing to report. With an
                     upgrade out, the badge says it. --}}
                @if (\App\Support\UpdateChecker::enabled() && ! $rdUpgrade)
                    <button type="button" class="rd-sidebar-status {{ $rdChecked ? 'rd-sidebar-status-ok' : 'rd-sidebar-status-unknown' }}"
                            data-bs-toggle="modal" data-bs-target="#rd-about"
                            title="{{ __('mytel_ui.nav_release_status') }}">
                        @if ($rdChecked)
                            <i class="ri-check-line"></i>{{ __('nav.up_to_date') }}
                        @else
                            <i class="rd-dot rd-dot-lg"></i>{{ __('nav.release_check_unavailable') }}
                        @endif
                    </button>
                @endif
                {{-- The one place an upgrade shows, with the link to act on it. --}}
                @if ($rdUpgrade && $mytelReleaseUrl($rdUpgrade))
                    <a href="{{ $mytelReleaseUrl($rdUpgrade) }}" target="_blank" rel="noopener"
                       class="rd-shell-badge"
                       title="{{ __('nav.version_version_is_available_opens', ['version' => $rdUpgrade]) }}"><i class="ri-download-cloud-2-line"></i>{{ __('nav.update_to_v_version', ['version' => $rdUpgrade]) }}</a>
                @endif
            </div>
        @endif

        {{-- The site of the vendor, always; then the operator's support and documentation
             links where the operator set them. --}}
        @if (config('brand.website') || config('brand.support_url') || config('brand.docs_url'))
            <div class="mytel-sidebar-links">
                @include('layouts.partials.site-link')
                @if (config('brand.support_url'))
                    <a href="{{ config('brand.support_url') }}" target="_blank" rel="noopener">
                        <i class="ri-customer-service-2-line"></i><span>{{ __('mytel_ui.nav_support') }}</span>
                    </a>
                @endif
                @if (config('brand.docs_url'))
                    <a href="{{ config('brand.docs_url') }}" target="_blank" rel="noopener">
                        <i class="ri-book-open-line"></i><span>{{ __('mytel_ui.nav_documentation') }}</span>
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
