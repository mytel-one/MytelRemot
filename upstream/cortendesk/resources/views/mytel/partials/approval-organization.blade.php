{{--
    The organization a pending device is approved into, when the approver has a choice.

    Self-contained: it needs the device and nothing else from the view that includes it,
    and renders nothing unless a platform administrator is approving, in an installation
    with several organizations, a device that belongs to none. Elsewhere the device takes
    its organization by itself (App\MyTel\Support\DevicePlacement). The component side is
    App\Livewire\Concerns\ApprovesDevices.
--}}
@php
    $approvalChoices = \App\MyTel\Support\DevicePlacement::approvalChoices($device);
    $approvalField = 'approvalOrganizations.'.$device->id;
@endphp
@if ($approvalChoices !== [])
    <select class="form-select form-select-sm d-inline-block w-auto me-2 mytel-approval-organization"
            wire:model="{{ $approvalField }}"
            aria-label="{{ __('mytel.organization') }}">
        <option value="">{{ __('mytel.error_choose_organization') }}</option>
        @foreach ($approvalChoices as $approvalId => $approvalName)
            <option value="{{ $approvalId }}">{{ $approvalName }}</option>
        @endforeach
    </select>
    @error($approvalField)
        <span class="text-danger d-block">{{ $message }}</span>
    @enderror
@endif
