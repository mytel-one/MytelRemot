{{-- The product lock-up: the official app icon and the product name from
     configuration. The first word carries the ink, the rest the accent — the
     same two tones as the official lock-up. Nothing here draws the mark.

     @var string|null $url    where the lock-up leads (default: the overview)
     @var string|null $size   sm | md | lg  (default md)
     @var string|null $class  extra classes on the link --}}
@php
    $mytelName = trim((string) config('brand.name'));
    $mytelFirst = strtok($mytelName, ' ') ?: $mytelName;
    $mytelRest = trim(substr($mytelName, strlen($mytelFirst)));
@endphp
<a href="{{ $url ?? route('overview') }}" class="mytel-brand {{ $class ?? '' }}">
    <img src="{{ asset('assets/images/brand/icon-192.png') }}" alt="" width="36" height="36"
         class="mytel-brand-icon mytel-brand-icon-{{ $size ?? 'md' }}">
    <span class="mytel-brand-word">{{ $mytelFirst }}@if ($mytelRest) <em>{{ $mytelRest }}</em>@endif</span>
</a>
