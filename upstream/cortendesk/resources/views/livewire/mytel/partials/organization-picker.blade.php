{{-- Shown to a platform administrator, who may hold the screen to one organization.
     Parameter: $organizations. An organization-bound account never gets here. --}}
@if ($organizations->isNotEmpty())
    <select class="form-select rd-toolbar-filter" wire:model.live="organization" aria-label="{{ __('mytel.organization') }}">
        <option value="">{{ __('mytel.all_organizations') }}</option>
        @foreach ($organizations as $organization)
            <option value="{{ $organization->getKey() }}">{{ $organization->name }}</option>
        @endforeach
    </select>
@endif
