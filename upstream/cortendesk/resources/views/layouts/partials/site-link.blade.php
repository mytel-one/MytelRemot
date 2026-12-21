{{-- The address of the vendor's site, as a link that opens the site in a new
     tab. The address is an island of its own (bdi): it reads from the left in
     a right-to-left page. Nothing is rendered where the brand configuration
     names no site: a customer who renamed the product and kept no site of the
     vendor's gets no link to it.

     @var string|null $class  extra classes on the link --}}
@php($mytelSite = trim((string) config('brand.website')))
@if ($mytelSite !== '')
    <a href="{{ $mytelSite }}" target="_blank" rel="noopener" class="mytel-site-link {{ $class ?? '' }}"
       title="{{ __('mytel_ui.nav_website') }}">
        <i class="ri-global-line" aria-hidden="true"></i><bdi>{{ \parse_url($mytelSite, PHP_URL_HOST) ?: $mytelSite }}</bdi>
    </a>
@endif
