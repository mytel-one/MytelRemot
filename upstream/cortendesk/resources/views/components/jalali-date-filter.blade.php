{{-- A date filter of a log screen. Outside Persian the page shows the date input
     it passes in the slot, exactly as written: the browser's own date picker.

     Persian has no browser date picker for the Jalali calendar, so the filter
     there is a text field for a typed day, "YYYY/MM/DD" in Persian or Latin
     digits. $property is the text property of the component that holds it
     (Livewire\Concerns\FiltersByJalaliDate), $label the key of the filter's
     name. --}}
@props(['property', 'label'])

{{-- Plain PHP, not @if: while a Livewire component renders, every Blade block
     directive leaves an HTML comment in the page, and the other languages
     must render exactly what they rendered before. --}}
<?php
use App\Support\Locale;

if (Locale::isPersian()) { ?>
<div class="rd-toolbar-filter d-flex flex-column gap-1">
    <input type="text" class="form-control @error($property) is-invalid @enderror" wire:model.live="{{ $property }}"
           dir="ltr" inputmode="numeric" autocomplete="off"
           placeholder="{{ __('logs.jalali_date_placeholder') }}" aria-label="{{ __($label) }}"
           title="{{ __('logs.jalali_date_help') }}">
    @error($property) <div class="text-danger fs-13">{{ $message }}</div> @enderror
</div>
<?php } else { ?>
{{ $slot }}
<?php } ?>
