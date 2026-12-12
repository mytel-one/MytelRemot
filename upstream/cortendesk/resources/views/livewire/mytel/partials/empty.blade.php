{{-- An empty list. Parameters: $icon (a Remix Icon class), $title, optional $text and $action.
     $action is the label of the button that opens the create form, for a list the account may
     add to. A list that is empty because a search or a filter finds nothing passes no button:
     adding the first row is not the way out of that one. --}}
<div class="rd-empty">
    <div class="rd-empty-icon"><i class="{{ $icon }}"></i></div>
    <p class="rd-empty-title">{{ $title }}</p>
    @isset($text)
        <p class="rd-empty-text">{{ $text }}</p>
    @endisset
    @isset($action)
        <button type="button" class="btn btn-sm btn-outline-light" wire:click="create">
            <i class="ri-add-line me-1"></i>{{ $action }}
        </button>
    @endisset
</div>
