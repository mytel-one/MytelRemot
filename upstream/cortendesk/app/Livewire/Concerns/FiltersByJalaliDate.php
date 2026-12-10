<?php

namespace App\Livewire\Concerns;

use App\Support\Locale;
use DateTimeImmutable;

/**
 * The date range filters of a log screen in Persian.
 *
 * dateFrom and dateTo stay Gregorian "Y-m-d" in every language: the URL
 * carries them, the dashboard links pass them and the query compares them. No
 * browser has a date picker for the Jalali calendar, so in Persian the two
 * filters are text fields (x-jalali-date-filter) bound to the properties
 * below. They show the Jalali day and take one typed as "YYYY/MM/DD", in
 * Persian or Latin digits; a day that does not exist (1405/12/31 in a year
 * that is not a leap year) is refused and the filter stays as it was.
 *
 * The component calls syncJalaliFilters() at the end of mount() and lists the
 * two properties in resetFilters() next to dateFrom and dateTo.
 */
trait FiltersByJalaliDate
{
    /** The Jalali day the Persian "from" filter shows. Never in the URL. */
    public string $dateFromJalali = '';

    /** The same for the "to" filter. */
    public string $dateToJalali = '';

    public function updatedDateFromJalali(): void
    {
        $this->readJalaliFilter('dateFrom', 'dateFromJalali');
    }

    public function updatedDateToJalali(): void
    {
        $this->readJalaliFilter('dateTo', 'dateToJalali');
    }

    /** The text fields as the filters stand: at mount, a link may have set them. */
    protected function syncJalaliFilters(): void
    {
        foreach (['dateFrom' => 'dateFromJalali', 'dateTo' => 'dateToJalali'] as $filter => $property) {
            $this->{$property} = self::jalaliText($this->{$filter});
        }
    }

    private function readJalaliFilter(string $filter, string $property): void
    {
        $typed = trim(Locale::latinDigits($this->{$property}));
        $this->resetErrorBag($property);

        // A whole day is "1405/09/19". Anything shorter that is made of digits
        // and separators is still being typed: nothing to apply, nothing to refuse.
        $whole = preg_match('/^\d{4}[\/-]\d{1,2}[\/-]\d{1,2}$/', $typed) === 1;

        if ($typed !== '' && ! $whole && preg_match('/^[0-9\/-]*$/', $typed) === 1) {
            return;
        }

        $gregorian = $typed === '' ? '' : Locale::parseJalaliDate($typed);

        if ($gregorian === null) {
            $this->addError($property, __('validation.jalali_date'));

            return;
        }

        $this->{$filter} = $gregorian;
        $this->{$property} = self::jalaliText($gregorian);
        $this->resetPage();
    }

    /**
     * The Jalali day a filter shows, from the Gregorian "Y-m-d" it holds; ''
     * when that is anything else. A URL carries what it carries: a filter
     * that is not a real day is left exactly as it was and shows nothing.
     */
    private static function jalaliText(string $gregorian): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $gregorian);

        return $date !== false && $date->format('Y-m-d') === $gregorian ? Locale::date($date) : '';
    }
}
