<?php

use App\Livewire\ConsoleAuditList;
use App\Models\User;
use App\Support\Label;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| The audit filter follows the console language
|--------------------------------------------------------------------------
| ConsoleAuditList falls back to an English name for every action and area and
| looks the name up in labels.php (App\Support\Label). An action added without
| its label reads English in every language: DEF-008, the actions and areas of
| the organizations pages.
*/

/** The two languages the catalogs must be complete in (docs/LOCALIZATION.md). */
const AUDIT_LABEL_LANGUAGES = ['en', 'fa'];

function auditLabelAdmin(string $locale): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

it('names every audit action and area in both required catalogs', function (string $locale) {
    app()->setLocale($locale);

    foreach (ConsoleAuditList::ACTIONS as $code => $english) {
        expect(Lang::has(Label::key('audit_action', $code)))
            ->toBeTrue("The $locale catalog has no name for the audit action $code.");
    }

    foreach (ConsoleAuditList::AREAS as $code => $english) {
        expect(Lang::has(Label::key('audit_area', $english)))
            ->toBeTrue("The $locale catalog has no name for the audit area $code.");
    }
})->with(AUDIT_LABEL_LANGUAGES);

it('keeps the English names the component falls back to', function () {
    app()->setLocale('en');

    foreach (ConsoleAuditList::ACTIONS as $code => $english) {
        expect(Label::get('audit_action', $code, $english))->toBe($english);
    }

    foreach (ConsoleAuditList::AREAS as $code => $english) {
        expect(Label::get('audit_area', $english, $english))->toBe($english);
    }
});

it('carries no name for an action or an area that is gone', function (string $locale) {
    // Catalog keys, without the "labels." prefix Label::key() adds.
    $known = array_map(
        fn (string $key) => Str::after($key, 'labels.'),
        [
            ...array_map(fn (string $code) => Label::key('audit_action', $code), array_keys(ConsoleAuditList::ACTIONS)),
            ...array_map(fn (string $english) => Label::key('audit_area', $english), array_values(ConsoleAuditList::AREAS)),
            // The group of an action whose prefix has no area (groupedActions).
            Label::key('audit_area', 'Other'),
        ],
    );
    $carried = array_keys(array_filter(
        require lang_path($locale.'/labels.php'),
        fn ($value, $key) => str_starts_with($key, 'audit_'),
        ARRAY_FILTER_USE_BOTH,
    ));

    expect(array_diff($carried, $known))->toBe([]);
})->with(AUDIT_LABEL_LANGUAGES);

it('renders the whole filter in the language of the console', function (string $locale) {
    app()->setLocale($locale);
    $filter = Livewire::actingAs(auditLabelAdmin($locale))->test(ConsoleAuditList::class);

    foreach (ConsoleAuditList::groupedActions() as $englishArea => $actions) {
        $area = Label::get('audit_area', $englishArea, $englishArea);
        $filter->assertSeeHtml('<optgroup label="'.e($area).'">');

        foreach ($actions as $code => $english) {
            $name = Label::get('audit_action', $code, $english);
            $filter->assertSeeHtml('<option value="'.$code.'">'.e($name).'</option>');

            if ($locale !== 'en') {
                // An English name here is the fallback showing through.
                expect($name)->not->toBe($english);
            }
        }
    }
})->with(AUDIT_LABEL_LANGUAGES);

it('shows the filter of the audit page in the language of the signed-in administrator', function (string $locale, string $group, string $option, string $other) {
    $this->actingAs(auditLabelAdmin($locale))
        ->get(route('logs.console'))
        ->assertOk()
        ->assertSeeHtml('<optgroup label="'.$group.'">')
        ->assertSeeHtml($option)
        ->assertDontSee($other, false);
})->with([
    'English' => ['en', 'Customers', '<option value="customer.create">Customer created</option>', 'ساخت مشتری'],
    'Persian' => ['fa', 'مشتریان', '<option value="customer.create">ساخت مشتری</option>', 'Customer created'],
]);
