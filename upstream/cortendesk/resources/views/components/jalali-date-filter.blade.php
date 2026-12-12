{{-- A date filter of a log screen: its name over the field, in every language.
     Outside Persian the field is the date input the page passes in the slot,
     exactly as written: the browser's own date picker.

     Persian has no browser date picker for the Jalali calendar, so the filter
     there is a text field for a typed day, "YYYY/MM/DD" in Persian or Latin
     digits. It carries a calendar icon where the English field has its picker,
     and its text sits at the start of the line like every other field of the
     page; the format is its placeholder and the worked example its tooltip.
     $property is the text property of the component that holds it
     (Livewire\Concerns\FiltersByJalaliDate), $label the key of the filter's
     name.

     The wrapper (rd-toolbar-labelled) is taller than the other controls of the
     toolbar: the stylesheet lines the toolbar up with its bottom edge. --}}
@props(['property', 'label'])

{{-- Plain PHP, not @if: while a Livewire component renders, every Blade block
     directive leaves an HTML comment in the page, and the slot must render
     exactly what the page wrote. --}}
<?php

use App\Support\Locale;

if (Locale::isPersian()) { ?>
<div class="rd-toolbar-filter rd-toolbar-labelled d-flex flex-column gap-1">
    <label class="d-block">
        <span class="form-label mb-0 d-block">{{ __($label) }}</span>
        <span class="input-group">
            <span class="input-group-text py-0"><i class="ri-calendar-line"></i></span>
            <input type="text" class="form-control rd-jalali-date text-start @error($property) is-invalid @enderror" wire:model.live="{{ $property }}"
                   dir="ltr" inputmode="numeric" autocomplete="off"
                   placeholder="{{ __('logs.jalali_date_placeholder') }}"
                   title="{{ __('logs.jalali_date_help') }}">
        </span>
    </label>
    @error($property) <div class="text-danger fs-13">{{ $message }}</div> @enderror
</div>
<?php } else { ?>
<div class="rd-toolbar-filter rd-toolbar-labelled d-flex flex-column gap-1">
    <label class="d-block">
        <span class="form-label mb-0 d-block">{{ __($label) }}</span>
        {{ $slot }}
    </label>
</div>
<?php } ?>
