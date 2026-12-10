{{-- An empty list. Parameters: $icon (a Remix Icon class), $title, optional $text. --}}
<div class="rd-empty">
    <div class="rd-empty-icon"><i class="{{ $icon }}"></i></div>
    <p class="rd-empty-title">{{ $title }}</p>
    @isset($text)
        <p class="rd-empty-text">{{ $text }}</p>
    @endisset
</div>
