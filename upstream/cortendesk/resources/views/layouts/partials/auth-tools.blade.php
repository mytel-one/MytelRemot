{{-- The language menu and the theme switch of the signed-out pages, as the top bar
     of the console has them. Shown twice by the guest layout: in the top corner
     from the tablet width up, and on a phone in the row of the lock-up. --}}
<div class="d-flex align-items-center gap-2">
    <button type="button" class="btn btn-sm btn-outline-secondary rd-theme-toggle" data-rd-toggle="theme"
            title="{{ __('nav.theme_mode') }}" aria-label="{{ __('nav.theme_mode') }}">
        <i class="ri-moon-line"></i>
    </button>

    <div class="dropdown">
        @include('layouts.partials.language-menu', ['toggleClass' => 'btn btn-sm btn-outline-secondary'])
    </div>
</div>
