<?php

use App\Livewire\AlarmLogList;
use App\Livewire\ConnectionLog;
use App\Livewire\ConsoleAuditList;
use App\Livewire\FileTransferLog;
use App\Livewire\LoginLogList;
use App\Models\AlarmLog;
use App\Models\AuditConnection;
use App\Models\AuditFileTransfer;
use App\Models\ConsoleAudit;
use App\Models\LoginLog;
use App\Models\User;
use Livewire\Livewire;

/*
 * The date range filters of the five log screens in Persian. No browser has
 * a date picker for the Jalali calendar, so there the two filters are text
 * fields (FiltersByJalaliDate) that take "YYYY/MM/DD" with Persian or Latin
 * digits. dateFrom and dateTo stay the Gregorian "Y-m-d" they always were:
 * the URL carries them and the query compares them. Every other language
 * keeps its type="date" inputs as they are.
 */

/** 19 Azar 1405, and its Gregorian day. */
const JALALI_DAY = '۱۴۰۵/۰۹/۱۹';

const JALALI_DAY_GREGORIAN = '2026-12-10';

/** Each screen: the component, the name jalaliFilterRow() knows it by, and the route of its page. */
const JALALI_SCREENS = [
    'connections' => [ConnectionLog::class, 'connections', 'logs.connections'],
    'file transfers' => [FileTransferLog::class, 'file transfers', 'logs.file-transfers'],
    'logins' => [LoginLogList::class, 'logins', 'logs.logins'],
    'alarms' => [AlarmLogList::class, 'alarms', 'logs.alarms'],
    'console audit' => [ConsoleAuditList::class, 'console audit', 'logs.console'],
];

// What a test that drives a component gets from the list: the class and the name a row is made by.
$jalaliComponents = array_map(fn (array $screen) => array_slice($screen, 0, 2), JALALI_SCREENS);

// Only the class, for a test that needs no row.
$jalaliClasses = array_map(fn (array $screen) => $screen[0], JALALI_SCREENS);

// Every screen once more in a language that keeps its date inputs.
$jalaliOtherLanguages = [];
foreach (JALALI_SCREENS as $name => $screen) {
    foreach (['English' => 'en', 'German' => 'de'] as $language => $locale) {
        $jalaliOtherLanguages["$name in $language"] = [...$screen, $locale];
    }
}

/** An administrator of the logs, in the language given. */
function jalaliFilterAdmin(string $locale = 'en'): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

/** A row that shows $marker on the screen, made at ten in the morning of a Gregorian day. */
function jalaliFilterRow(string $screen, string $marker, string $day): void
{
    test()->travelTo("$day 10:00:00");

    match ($screen) {
        'connections' => AuditConnection::create([
            'action' => 'close', 'rustdesk_id' => $marker, 'from_peer' => '111222333',
            'from_name' => 'ops-laptop', 'ip' => '203.0.113.10', 'conn_type' => 0,
        ]),
        'file transfers' => AuditFileTransfer::create([
            'rustdesk_id' => $marker, 'path' => '/a', 'info' => '{}', 'direction' => 0,
        ]),
        'logins' => LoginLog::create([
            'username' => $marker, 'client' => 'console', 'ip' => '192.0.2.1', 'successful' => true,
        ]),
        'alarms' => AlarmLog::create([
            'rustdesk_id' => $marker, 'uuid' => 'u-'.$marker, 'typ' => 0, 'info' => '{}',
        ]),
        // The console audit trail shows the summary of an action.
        'console audit' => ConsoleAudit::system('user.create', $marker, 'user', 'jalali-filter'),
        default => throw new InvalidArgumentException("No log screen named $screen"),
    };
}

it('filters a log screen by a Jalali day typed in Persian digits', function (string $component, string $screen) {
    jalaliFilterRow($screen, 'jalali-120000001', JALALI_DAY_GREGORIAN);
    jalaliFilterRow($screen, 'jalali-120000002', '2026-11-10');
    app()->setLocale('fa');

    Livewire::actingAs(jalaliFilterAdmin())
        ->test($component)
        ->assertSee('jalali-120000001')
        ->assertSee('jalali-120000002')
        ->set('dateFromJalali', JALALI_DAY)
        ->assertSet('dateFrom', JALALI_DAY_GREGORIAN)
        ->assertSet('dateFromJalali', JALALI_DAY)
        ->assertHasNoErrors()
        ->assertSee('jalali-120000001')
        ->assertDontSee('jalali-120000002');
})->with($jalaliComponents);

it('takes the same day in Latin and in Arabic-Indic digits, and shows it again in Persian', function (string $component, string $screen) {
    jalaliFilterRow($screen, 'jalali-120000001', JALALI_DAY_GREGORIAN);
    jalaliFilterRow($screen, 'jalali-120000002', '2026-11-10');
    app()->setLocale('fa');

    // Padded or not: "1405/9/19" and its Persian twin are whole days too.
    foreach (['1405/09/19', '1405/9/19', '١٤٠٥/٠٩/١٩', '۱۴۰۵/۹/۱۹'] as $typed) {
        Livewire::actingAs(jalaliFilterAdmin())
            ->test($component)
            ->set('dateFromJalali', $typed)
            ->assertSet('dateFrom', JALALI_DAY_GREGORIAN)
            ->assertSet('dateFromJalali', JALALI_DAY)
            ->assertHasNoErrors()
            ->assertSee('jalali-120000001')
            ->assertDontSee('jalali-120000002');
    }
})->with($jalaliComponents);

it('narrows a log screen from both ends', function (string $component, string $screen) {
    // Four days: the month before, the day itself, the day after and the last of the four.
    jalaliFilterRow($screen, 'jalali-120000002', '2026-11-10');
    jalaliFilterRow($screen, 'jalali-120000001', JALALI_DAY_GREGORIAN);
    jalaliFilterRow($screen, 'jalali-120000003', '2026-12-11');
    jalaliFilterRow($screen, 'jalali-120000004', '2026-12-21');
    app()->setLocale('fa');

    // From the 19th of Azar up to the 20th: two of the four rows.
    Livewire::actingAs(jalaliFilterAdmin())
        ->test($component)
        ->set('dateFromJalali', JALALI_DAY)
        ->set('dateToJalali', '۱۴۰۵/۰۹/۲۰')
        ->assertSet('dateFrom', JALALI_DAY_GREGORIAN)
        ->assertSet('dateTo', '2026-12-11')
        ->assertHasNoErrors()
        ->assertSee('jalali-120000001')
        ->assertSee('jalali-120000003')
        ->assertDontSee('jalali-120000002')
        ->assertDontSee('jalali-120000004');
})->with($jalaliComponents);

it('refuses a Jalali day that does not exist, and keeps the filter as it was', function (string $component, string $screen) {
    jalaliFilterRow($screen, 'jalali-120000001', JALALI_DAY_GREGORIAN);
    jalaliFilterRow($screen, 'jalali-120000002', '2026-11-10');
    app()->setLocale('fa');

    // 1405 is not a leap year: Esfand has 29 days. And no year has 13 months or a month 0.
    foreach (['۱۴۰۵/۱۲/۳۰', '۱۴۰۵/۱۲/۳۱', '۱۴۰۵/۱۳/۰۱', '۱۴۰۵/۰۰/۱۰', '۱۴۰۵/۰۹/۳۲'] as $typed) {
        Livewire::actingAs(jalaliFilterAdmin())
            ->test($component)
            ->set('dateFromJalali', JALALI_DAY)
            ->set('dateFromJalali', $typed)
            ->assertHasErrors(['dateFromJalali'])
            ->assertSet('dateFrom', JALALI_DAY_GREGORIAN)
            ->assertSee(__('validation.jalali_date'))
            // The rows are still the ones of the filter that stayed.
            ->assertSee('jalali-120000001')
            ->assertDontSee('jalali-120000002');
    }
})->with($jalaliComponents);

it('refuses a text that is no day at all', function (string $component) {
    app()->setLocale('fa');

    foreach (['yesterday', '1405.09.19', '1405/09/19 10:00'] as $typed) {
        Livewire::actingAs(jalaliFilterAdmin())
            ->test($component)
            ->set('dateFromJalali', $typed)
            ->assertHasErrors(['dateFromJalali'])
            ->assertSet('dateFrom', '')
            ->assertSee(__('validation.jalali_date'));
    }
})->with($jalaliClasses);

it('says nothing while a day is still being typed', function (string $component) {
    app()->setLocale('fa');

    // Nothing is applied and nothing is refused until the day is whole.
    Livewire::actingAs(jalaliFilterAdmin())
        ->test($component)
        ->set('dateFromJalali', '۱')
        ->assertHasNoErrors()
        ->assertSet('dateFrom', '')
        ->set('dateFromJalali', '۱۴۰۵')
        ->assertHasNoErrors()
        ->assertSet('dateFrom', '')
        ->set('dateFromJalali', '۱۴۰۵/۰۹')
        ->assertHasNoErrors()
        ->assertSet('dateFrom', '')
        ->assertDontSee(__('validation.jalali_date'));
})->with($jalaliClasses);

it('keeps the last whole day while one is being erased, and clears the filter with the field', function (string $component, string $screen) {
    jalaliFilterRow($screen, 'jalali-120000001', JALALI_DAY_GREGORIAN);
    jalaliFilterRow($screen, 'jalali-120000002', '2026-11-10');
    app()->setLocale('fa');

    Livewire::actingAs(jalaliFilterAdmin())
        ->test($component)
        ->set('dateFromJalali', JALALI_DAY)
        // Erasing the day leaves "1405/09", which is no whole day: the filter stays.
        ->set('dateFromJalali', '۱۴۰۵/۰۹')
        ->assertHasNoErrors()
        ->assertSet('dateFrom', JALALI_DAY_GREGORIAN)
        ->set('dateFromJalali', '۱۴۰۵')
        ->assertHasNoErrors()
        ->assertSet('dateFrom', JALALI_DAY_GREGORIAN)
        // Erasing the rest clears it.
        ->set('dateFromJalali', '')
        ->assertHasNoErrors()
        ->assertSet('dateFrom', '')
        ->assertSee('jalali-120000001')
        ->assertSee('jalali-120000002');
})->with($jalaliComponents);

it('clears the Jalali fields with the other filters', function (string $component) {
    app()->setLocale('fa');

    Livewire::actingAs(jalaliFilterAdmin())
        ->test($component)
        ->set('dateFromJalali', JALALI_DAY)
        ->set('dateToJalali', JALALI_DAY)
        ->call('resetFilters')
        ->assertSet('dateFrom', '')
        ->assertSet('dateTo', '')
        ->assertSet('dateFromJalali', '')
        ->assertSet('dateToJalali', '');
})->with($jalaliClasses);

it('shows the Gregorian days a link carries as Jalali ones', function (string $component) {
    app()->setLocale('fa');

    Livewire::actingAs(jalaliFilterAdmin())
        ->withQueryParams(['dateFrom' => JALALI_DAY_GREGORIAN, 'dateTo' => JALALI_DAY_GREGORIAN])
        ->test($component)
        ->assertSet('dateFromJalali', JALALI_DAY)
        ->assertSet('dateToJalali', JALALI_DAY)
        ->assertHasNoErrors();
})->with($jalaliClasses);

it('leaves a filter that a link filled with anything else as it was', function (string $component) {
    // The URL is not typed by the console: it must not be able to break the page.
    foreach (['yesterday', '2026-13-45', '2026-1-5', '0'] as $carried) {
        app()->setLocale('fa');

        Livewire::actingAs(jalaliFilterAdmin())
            ->withQueryParams(['dateFrom' => $carried])
            ->test($component)
            ->assertSet('dateFrom', $carried)
            ->assertSet('dateFromJalali', '')
            ->assertHasNoErrors();
    }
})->with($jalaliClasses);

it('gives a Persian log screen text fields for the two days', function (string $component, string $screen, string $route) {
    $this->actingAs(jalaliFilterAdmin('fa'))
        ->get(route($route))
        ->assertOk()
        // The placeholder names the format. A real day there, in the digits of a typed
        // one, made a filter that was not applied look as if it were.
        ->assertSee('placeholder="'.__('logs.jalali_date_placeholder').'"', false)
        ->assertDontSee('placeholder="'.JALALI_DAY.'"', false)
        ->assertSee('wire:model.live="dateFromJalali"', false)
        ->assertSee('wire:model.live="dateToJalali"', false)
        ->assertSee(__('logs.jalali_date_help'))
        ->assertDontSee('type="date"', false)
        ->assertDontSee('wire:model.live="dateFrom"', false);
})->with(JALALI_SCREENS);

it('keeps the date inputs of every other language as they were', function (string $component, string $screen, string $route, string $locale) {
    $this->actingAs(jalaliFilterAdmin($locale))
        ->get(route($route))
        ->assertOk()
        ->assertSee('type="date"', false)
        ->assertSee('wire:model.live="dateFrom"', false)
        ->assertSee('wire:model.live="dateTo"', false)
        ->assertDontSee('wire:model.live="dateFromJalali"', false)
        ->assertDontSee('placeholder="'.JALALI_DAY.'"', false);
})->with($jalaliOtherLanguages);

it('still filters by a Gregorian day in a language that keeps its date inputs', function (string $component, string $screen) {
    jalaliFilterRow($screen, 'jalali-120000001', JALALI_DAY_GREGORIAN);
    jalaliFilterRow($screen, 'jalali-120000002', '2026-11-10');

    Livewire::actingAs(jalaliFilterAdmin('de'))
        ->test($component)
        ->set('dateFrom', JALALI_DAY_GREGORIAN)
        ->assertSet('dateFrom', JALALI_DAY_GREGORIAN)
        ->assertHasNoErrors()
        ->assertSee('jalali-120000001')
        ->assertDontSee('jalali-120000002');
})->with($jalaliComponents);
