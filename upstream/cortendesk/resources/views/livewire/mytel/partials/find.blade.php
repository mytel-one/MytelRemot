{{-- A search input. Parameters: $property (the wire:model), $placeholder.
     Marked as "not a sign-in field" like every other search box (#125). --}}
<div class="input-group">
    <span class="input-group-text"><i class="ri-search-line"></i></span>
    <input type="search" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore data-form-type="other"
           class="form-control" placeholder="{{ \App\Support\SearchHint::placeholder($placeholder) }}" wire:model.live.debounce.300ms="{{ $property }}">
</div>
