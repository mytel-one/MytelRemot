{{-- The outcome of the last action: @include('livewire.mytel.partials.notice') reads $notice. --}}
@if (isset($notice) && $notice !== null)
    <div class="alert alert-{{ $notice['tone'] }} py-2 mb-3" role="status">{{ $notice['text'] }}</div>
@endif
