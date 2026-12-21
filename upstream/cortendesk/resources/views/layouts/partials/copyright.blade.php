{{-- The line of the brand under every page of the console: the year and the
     vendor. The name of the vendor leads to the site of the vendor where the
     brand configuration names one. Nothing is rendered where no vendor is
     configured. The line of an e-mail is written by hand in mail/layout, with
     inline styles, as every mail template is.

     @var string|null $class  extra classes on the line --}}
@php
    $mytelVendor = trim((string) config('brand.vendor'));
    $mytelSite = trim((string) config('brand.website'));
@endphp
@if ($mytelVendor !== '')
    <p class="mytel-copyright {{ $class ?? '' }}">{!! __('mytel_ui.copyright', [
        'year' => \App\Support\Locale::year(now()->year),
        'vendor' => '<bdi>'.($mytelSite !== ''
            ? '<a href="'.e($mytelSite).'" target="_blank" rel="noopener" title="'.e(\parse_url($mytelSite, PHP_URL_HOST) ?: $mytelSite).'">'.e($mytelVendor).'</a>'
            : e($mytelVendor)).'</bdi>',
    ]) !!}</p>
@endif
