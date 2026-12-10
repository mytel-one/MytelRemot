{{-- MyTel Remote navigation entries (ADR-002). Included by the sidebar inside its
     <ul class="rd-nav">, so this file holds list items only. Each link shows when the
     account may open the page; the pages check the same thing again themselves. --}}
@php
    $navUser = auth()->user();
    $navOrganizations = $navUser?->isPlatformAdmin();
    $navCustomers = $navUser?->consoleAllows('customer');
    $navCases = $navUser?->consoleAllows('support_case');
    $navTeams = $navUser?->consoleAllows('team');
    $navDepartments = $navUser?->consoleAllows('organization');
    $navWebhooks = $navUser?->consoleAllows('webhook');
@endphp

@if ($navOrganizations || $navCustomers || $navCases || $navTeams || $navDepartments || $navWebhooks)
    <li class="rd-nav-title">{{ __('mytel.nav_section') }}</li>
@endif

@if ($navOrganizations)
    <li class="rd-nav-item {{ request()->routeIs('mytel.organizations') ? 'rd-current' : '' }}">
        <a href="{{ route('mytel.organizations') }}" class="rd-nav-link {{ request()->routeIs('mytel.organizations') ? 'active' : '' }}">
            <i class="ri-community-line"></i>
            <span> {{ __('mytel.organizations') }} </span>
        </a>
    </li>
@endif

@if ($navCustomers)
    <li class="rd-nav-item {{ request()->routeIs('mytel.customers') ? 'rd-current' : '' }}">
        <a href="{{ route('mytel.customers') }}" class="rd-nav-link {{ request()->routeIs('mytel.customers') ? 'active' : '' }}">
            <i class="ri-building-2-line"></i>
            <span> {{ __('mytel.customers') }} </span>
        </a>
    </li>
@endif

@if ($navCases)
    <li class="rd-nav-item {{ request()->routeIs('mytel.support-cases') ? 'rd-current' : '' }}">
        <a href="{{ route('mytel.support-cases') }}" class="rd-nav-link {{ request()->routeIs('mytel.support-cases') ? 'active' : '' }}">
            <i class="ri-customer-service-2-line"></i>
            <span> {{ __('mytel.support_cases') }} </span>
        </a>
    </li>
@endif

@if ($navTeams)
    <li class="rd-nav-item {{ request()->routeIs('mytel.teams') ? 'rd-current' : '' }}">
        <a href="{{ route('mytel.teams') }}" class="rd-nav-link {{ request()->routeIs('mytel.teams') ? 'active' : '' }}">
            <i class="ri-team-line"></i>
            <span> {{ __('mytel.teams') }} </span>
        </a>
    </li>
@endif

@if ($navDepartments)
    <li class="rd-nav-item {{ request()->routeIs('mytel.departments') ? 'rd-current' : '' }}">
        <a href="{{ route('mytel.departments') }}" class="rd-nav-link {{ request()->routeIs('mytel.departments') ? 'active' : '' }}">
            <i class="ri-building-line"></i>
            <span> {{ __('mytel.departments') }} </span>
        </a>
    </li>
@endif

@if ($navWebhooks)
    <li class="rd-nav-item {{ request()->routeIs('mytel.webhooks') ? 'rd-current' : '' }}">
        <a href="{{ route('mytel.webhooks') }}" class="rd-nav-link {{ request()->routeIs('mytel.webhooks') ? 'active' : '' }}">
            <i class="ri-links-line"></i>
            <span> {{ __('mytel.webhooks') }} </span>
        </a>
    </li>
@endif
