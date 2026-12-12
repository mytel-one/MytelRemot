{{-- Language switcher: used in the top bar and on the sign-in page. POSTs to
     /locale, which saves the choice and returns to the same page.
     The mark is a globe: the generic "translate" glyph of the icon set carries
     a character of Chinese, which says nothing about Persian or English.
     On the signed-out pages ($toggleClass is set) the button also names the
     language of the page: there the icon alone did not say what the button is. --}}
@php
    $mytelLocale = app()->getLocale();
    // The language of the page first, then the others in their own words.
    $mytelLanguages = \App\Models\User::LOCALES;
    if (isset($mytelLanguages[$mytelLocale])) {
        $mytelLanguages = [$mytelLocale => $mytelLanguages[$mytelLocale]] + $mytelLanguages;
    }
@endphp
<a class="{{ $toggleClass ?? 'nav-link rd-topbar-btn' }} dropdown-toggle rd-no-caret rd-lang-menu" data-bs-toggle="dropdown" href="#" role="button"
   aria-haspopup="true" aria-expanded="false" title="{{ __('account.language') }}" aria-label="{{ __('account.language') }}">
    <i class="ri-global-line"></i>@isset($toggleClass)<span class="rd-lang-name">{{ $mytelLanguages[$mytelLocale] ?? $mytelLocale }}</span>@endisset
</a>
<div class="dropdown-menu dropdown-menu-end rd-dropdown-slide">
    <form method="POST" action="{{ route('locale') }}">
        @csrf
        {{-- The chosen one carries a mark, so the choice does not rest on colour alone. --}}
        @foreach($mytelLanguages as $code => $name)
            <button type="submit" name="locale" value="{{ $code }}" class="dropdown-item {{ $code === $mytelLocale ? 'active' : '' }}"
                    @if ($code === $mytelLocale) aria-current="true" @endif>
                <span class="rd-lang-check" aria-hidden="true">@if ($code === $mytelLocale)<i class="ri-check-line"></i>@endif</span>{{ $name }}
            </button>
        @endforeach
    </form>
</div>
