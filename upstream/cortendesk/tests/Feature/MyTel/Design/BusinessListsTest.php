<?php

use App\Livewire\ClientDownloadManager;
use App\Models\ClientDownload;
use App\MyTel\Livewire\Customers;
use App\MyTel\Livewire\Departments;
use App\MyTel\Livewire\Organizations;
use App\MyTel\Livewire\SupportCases;
use App\MyTel\Livewire\Teams;
use App\MyTel\Livewire\Webhooks;
use App\MyTel\Models\Department;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
use App\MyTel\Tenancy\OrganizationRegistry;
use App\MyTel\Tenancy\SystemRoles;
use App\Support\SearchHint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

/*
 * The business lists after the design audit of 2026-12-12 (groups E and M5): the six of them
 * built one way, an empty state that says which empty it is and sits where the card is, a
 * table that gives way to cards on a phone, and the identifiers of a row that keep their line.
 */

/** The HTML of a tested component, without the comments the template leaves around its blocks. */
function businessListsHtml(Testable $test): string
{
    return (string) preg_replace('/<!--.*?-->/s', '', $test->html());
}

/** A pattern that matches these pieces of markup one after the other, whatever blanks the template leaves between them. */
function businessListsChain(string ...$pieces): string
{
    return '/'.implode('\s*', array_map(fn (string $piece) => preg_quote($piece, '/'), $pieces)).'/';
}

/** The pieces of a button that opens a form, as every "New …" button is made: the icon, then the label. */
function businessListsButton(string $classes, string $action, string $icon, string $label): array
{
    return ['<button type="button" class="'.$classes.'" wire:click="'.$action.'">', '<i class="'.$icon.'"></i>', $label, '</button>'];
}

/** The pieces of a button held by the actions end of a toolbar. */
function businessListsInToolbar(array $button): array
{
    return array_merge(['<div class="rd-toolbar-actions">'], $button, ['</div>']);
}

/** The "New …" button of a list, in its toolbar: a primary button with the one icon every "New …" carries. */
function businessListsCreateButton(string $label): array
{
    return businessListsInToolbar(businessListsButton('btn btn-primary', 'create', 'ri-add-line', $label));
}

/** The pieces of the empty state, in the order the house writes it: an icon, a title, a text and, where it helps, the button that adds the first row. */
function businessListsEmptyState(string $icon, string $title, string $text, ?string $action = null): array
{
    $pieces = ['<div class="rd-empty">', '<div class="rd-empty-icon">', '<i class="'.$icon.'"></i>', '</div>', '<p class="rd-empty-title">', $title, '</p>', '<p class="rd-empty-text">', $text, '</p>'];

    if ($action !== null) {
        array_push($pieces, ...businessListsButton('btn btn-sm btn-outline-light', 'create', 'ri-add-line me-1', $action));
    }

    array_push($pieces, '</div>');

    return $pieces;
}

/** The six lists: the component class, and the keys of its page title, of its lead and of its "New …" button. */
function businessLists(): array
{
    return [
        'organizations' => [Organizations::class, 'mytel.organizations', 'mytel.organizations_hint', 'mytel.new_organization'],
        'customers' => [Customers::class, 'mytel.customers', 'mytel.customers_hint', 'mytel.new_customer'],
        'support cases' => [SupportCases::class, 'mytel.support_cases', 'mytel.cases_hint', 'mytel.new_case'],
        'teams' => [Teams::class, 'mytel.teams', 'mytel.teams_hint', 'mytel.new_team'],
        'departments' => [Departments::class, 'mytel.departments', 'mytel.departments_hint', 'mytel.new_department'],
        'webhooks' => [Webhooks::class, 'mytel.webhooks', 'mytel.webhooks_hint', 'mytel.new_webhook'],
    ];
}

/** The world of the tenancy tests, with one row in every list that has none yet. */
function businessListsSeeded(): array
{
    $world = Tenancy::world();
    $acme = $world['acme']->getKey();

    Team::create(['organization_id' => $acme, 'name' => 'Delta']);
    Department::create(['organization_id' => $acme, 'name' => 'Service desk']);
    SupportCase::create(['organization_id' => $acme, 'customer_id' => $world['acmeCustomer']->getKey(), 'subject' => 'Printer will not print', 'ticket_ref' => 'TCK-42']);
    Webhook::forceCreate(['organization_id' => $acme, 'name' => 'Ticket system', 'url' => 'http://127.0.0.1:9999/hook', 'secret' => 'whsec_test', 'events' => [Webhook::EVENT_CASE_CREATED]]);

    return $world;
}

it('builds every list the same way', function (string $component, string $title, string $lead, string $action) {
    $this->actingAs(Tenancy::admin(), 'web');

    $html = businessListsHtml(Livewire::test($component)->assertOk());

    // The page title names the list, so the card opens with the one sentence that says what it
    // holds and does not repeat the title. The "New …" button sits in the toolbar, where the
    // house makes a toolbar action a full-width row on a phone.
    expect($html)->toMatch(businessListsChain('<div class="card-header">', '<p class="rd-card-sub mb-0">', __($lead), '</p>', '</div>'))
        ->toMatch(businessListsChain(...businessListsCreateButton(__($action))))
        ->not->toMatch(businessListsChain('<h2 class="header-title">', __($title), '</h2>'))
        ->not->toContain('rd-card-actions')
        ->not->toContain('ri-user-add-line')
        // A table from md up and cards below: the table no longer runs off a phone.
        ->toContain('<div class="table-responsive d-none d-md-block">')
        ->toContain('<div class="d-md-none rd-cardlist">');
})->with(businessLists());

it('makes the two add buttons of the teams page the same way', function () {
    Tenancy::world();
    $this->actingAs(Tenancy::admin(), 'web');

    // An organization without an account in it, picked by hand, shows the second list empty.
    // (The technicians of an organization count the account that is signed in.)
    $empty = Tenancy::organization('Initech');
    $html = businessListsHtml(Livewire::test(Teams::class)->set('organization', (string) $empty->getKey())->assertOk());

    // The technicians are a second list on the page, so their card keeps a title of its own.
    expect($html)->toMatch(businessListsChain(...businessListsCreateButton(__('mytel.new_team'))))
        ->toMatch(businessListsChain(...businessListsInToolbar(businessListsButton('btn btn-primary', "\$set('showTechnicianModal', true)", 'ri-add-line', __('mytel.new_technician')))))
        ->toMatch(businessListsChain('<h2 class="header-title">', __('mytel.technicians'), '</h2>'))
        ->toMatch(businessListsChain(...businessListsEmptyState('ri-user-shared-line', __('mytel.no_technicians_yet'), __('mytel.technicians_you_add_appear_here'), __('mytel.new_technician'))));
});

it('says of an empty list that nothing was added yet, and offers the way to add the first row', function (string $component, string $icon, string $action, string $yet, string $appear) {
    $this->actingAs(Tenancy::admin(), 'web');

    if ($component === Organizations::class) {
        // The default organization is always there; an installation without any is made by hand.
        DB::table('organizations')->delete();
        OrganizationRegistry::flush();
    }

    $html = businessListsHtml(Livewire::test($component)->assertOk());

    // The title comes twice: once for the table, once for the cards.
    expect(substr_count($html, '<p class="rd-empty-title">'.__($yet).'</p>'))->toBe(2);

    // The empty state is under the table and in the card list, never in a cell of the table:
    // a cell spans the full width of the table, which can be wider than the card.
    expect($html)->toMatch(businessListsChain(...businessListsEmptyState($icon, __($yet), __($appear), __($action))))
        ->not->toContain('rd-empty-cell')
        ->toMatch(businessListsChain('<div class="d-none d-md-block">', '<div class="rd-empty">'))
        ->toMatch(businessListsChain('<div class="d-md-none rd-cardlist">', '<div class="rd-empty">'));
})->with([
    'organizations' => [Organizations::class, 'ri-community-line', 'mytel.new_organization', 'mytel.no_organizations_yet', 'mytel.organizations_you_add_appear_here'],
    'customers' => [Customers::class, 'ri-briefcase-line', 'mytel.new_customer', 'mytel.no_customers_yet', 'mytel.customers_you_add_appear_here'],
    'support cases' => [SupportCases::class, 'ri-customer-service-2-line', 'mytel.new_case', 'mytel.no_cases_yet', 'mytel.cases_you_add_appear_here'],
    'teams' => [Teams::class, 'ri-team-line', 'mytel.new_team', 'mytel.no_teams_yet', 'mytel.teams_you_add_appear_here'],
    'departments' => [Departments::class, 'ri-building-line', 'mytel.new_department', 'mytel.no_departments_yet', 'mytel.departments_you_add_appear_here'],
    'webhooks' => [Webhooks::class, 'ri-links-line', 'mytel.new_webhook', 'mytel.no_webhooks_yet', 'mytel.webhooks_you_add_appear_here'],
]);

it('says of a search that finds nothing that it found nothing, and offers no button', function (string $component, string $yet, string $match, string $hint) {
    $this->actingAs(Tenancy::admin(), 'web');

    // Adding a row is not the way out of an empty search: the block of the empty list ends with
    // its text, with no button after it.
    $html = businessListsHtml(Livewire::test($component)->set('search', 'zzz-nothing-matches')->assertOk());

    expect($html)->toMatch(businessListsChain('<p class="rd-empty-title">', __($match), '</p>', '<p class="rd-empty-text">', __($hint), '</p>', '</div>'))
        ->not->toContain(__('mytel.'.$yet));
})->with([
    'organizations' => [Organizations::class, 'no_organizations_yet', 'mytel.no_organizations_match', 'mytel.try_another_word_or_clear'],
    'customers' => [Customers::class, 'no_customers_yet', 'mytel.no_customers_match', 'mytel.try_another_word_or_clear'],
    'support cases' => [SupportCases::class, 'no_cases_yet', 'mytel.no_cases_match', 'mytel.try_another_word_or_status'],
    'teams' => [Teams::class, 'no_teams_yet', 'mytel.no_teams_match', 'mytel.try_another_word_or_clear'],
    'departments' => [Departments::class, 'no_departments_yet', 'mytel.no_departments_match', 'mytel.try_another_word_or_clear'],
]);

it('tells a support desk with nothing left to do apart from one with no case at all', function () {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);
    $this->actingAs($manager, 'web');

    $emptyButton = businessListsChain(...array_slice(businessListsButton('btn btn-sm btn-outline-light', 'create', 'ri-add-line me-1', __('mytel.new_case')), 0, 3));

    // Nothing filed at all.
    $html = businessListsHtml(Livewire::test(SupportCases::class)->assertOk());
    expect($html)->toMatch(businessListsChain('<p class="rd-empty-title">', __('mytel.no_cases_yet'), '</p>'))->toMatch($emptyButton);

    // A status picked by hand, before there is any case: the filter is what leaves the list empty.
    $html = businessListsHtml(Livewire::test(SupportCases::class)->set('status', 'done')->assertOk());
    expect($html)->toMatch(businessListsChain('<p class="rd-empty-title">', __('mytel.no_cases_match'), '</p>'))->not->toMatch($emptyButton);

    SupportCase::create([
        'organization_id' => $world['acme']->getKey(),
        'customer_id' => $world['acmeCustomer']->getKey(),
        'subject' => 'Printer swapped',
        'status' => SupportCase::RESOLVED,
    ]);

    // One case, finished. The page opens on what is still to do, and says that the queue is
    // clear rather than that no case exists. (The text names two options, so it reaches the
    // page with its quotes escaped.)
    $html = businessListsHtml(Livewire::test(SupportCases::class)->assertOk());
    expect($html)->toMatch(businessListsChain('<p class="rd-empty-title">', __('mytel.no_cases_to_do'), '</p>', '<p class="rd-empty-text">', e(__('mytel.finished_cases_are_under_finished')), '</p>'))
        ->toMatch($emptyButton)
        ->not->toContain(__('mytel.no_cases_yet'));

    // With every status in view the finished case is there, so nothing is said about an empty list.
    $html = businessListsHtml(Livewire::test(SupportCases::class)->set('status', 'all')->assertOk());
    expect($html)->toContain('Printer swapped')->not->toContain('rd-empty-title');

    // A single status that holds nothing, and a search that finds nothing.
    foreach ([['status', SupportCase::ON_HOLD], ['search', 'zzz-nothing-matches']] as [$property, $value]) {
        $html = businessListsHtml(Livewire::test(SupportCases::class)->set($property, $value)->assertOk());
        expect($html)->toMatch(businessListsChain('<p class="rd-empty-title">', __('mytel.no_cases_match'), '</p>', '<p class="rd-empty-text">', __('mytel.try_another_word_or_status'), '</p>'))
            ->not->toMatch($emptyButton);
    }
});

it('offers the way to add a first row only to an account that may add one', function (string $component, string $icon, string $yet, string $appear) {
    $world = Tenancy::world();
    $reader = Tenancy::user($world['acme'], SystemRoles::READ_ONLY_AUDITOR);
    $this->actingAs($reader, 'web');

    // The account is told what the list will hold, and that is all: it cannot add a row.
    $html = businessListsHtml(Livewire::test($component)->assertOk());

    expect($html)->toMatch(businessListsChain(...businessListsEmptyState($icon, __($yet), __($appear))))
        ->not->toContain('wire:click="create"');
})->with([
    'departments' => [Departments::class, 'ri-building-line', 'mytel.no_departments_yet', 'mytel.departments_you_add_appear_here'],
    'teams' => [Teams::class, 'ri-team-line', 'mytel.no_teams_yet', 'mytel.teams_you_add_appear_here'],
    'webhooks' => [Webhooks::class, 'ri-links-line', 'mytel.no_webhooks_yet', 'mytel.webhooks_you_add_appear_here'],
]);

it('gives every list a row that works on a phone', function (string $component, string $card, string $name) {
    businessListsSeeded();
    $this->actingAs(Tenancy::admin(), 'web');

    $html = businessListsHtml(Livewire::test($component)->assertOk());

    // A card of its own for the row, with the row's actions as buttons a thumb can hit.
    expect($html)->toMatch(businessListsChain('<div class="d-md-none rd-cardlist">', '<div class="rd-mini" wire:key="'.$card))
        ->toContain($name)
        ->toContain('<div class="rd-mini-acts justify-content-end mt-2">')
        ->toMatch(businessListsChain('class="rd-iconbtn"', 'title="'.__('common.edit').'"', 'aria-label="'.__('common.edit').'"', 'wire:click="edit('))
        ->toContain('<i class="ri-pencil-line"></i>')
        ->toContain('<i class="ri-delete-bin-line"></i>');
})->with([
    'organizations' => [Organizations::class, 'mo', 'Default organization'],
    'customers' => [Customers::class, 'mc', 'Ann Acme'],
    'support cases' => [SupportCases::class, 'mc', 'Printer will not print'],
    'teams' => [Teams::class, 'mt', 'Delta'],
    'departments' => [Departments::class, 'md', 'Service desk'],
    'webhooks' => [Webhooks::class, 'mw', 'Ticket system'],
]);

it('keeps the last link of a row flush with the header of its column', function (string $component) {
    businessListsSeeded();
    $this->actingAs(Tenancy::admin(), 'web');

    $html = businessListsHtml(Livewire::test($component)->assertOk());

    // One flex row with a gap carries the links. A margin left on every link but one came out
    // 12 px wide as soon as the last link of a row was not the one it was left off.
    expect($html)->not->toContain('rd-act me-2')
        ->toContain('<th class="text-end">'.__('common.action').'</th>')
        ->toContain('<td class="text-end rd-rowact">')
        ->toContain('<span class="d-inline-flex gap-2">');
})->with([
    'organizations' => Organizations::class,
    'customers' => Customers::class,
    'support cases' => SupportCases::class,
    'teams' => Teams::class,
    'departments' => Departments::class,
    'webhooks' => Webhooks::class,
]);

it('keeps the line of a slug and of a ticket reference in Persian, and writes the identifier inside it', function () {
    businessListsSeeded();
    $this->actingAs(Tenancy::admin(), 'web');

    $english = businessListsHtml(Livewire::test(Organizations::class)->assertOk())
        .businessListsHtml(Livewire::test(SupportCases::class)->assertOk());

    expect($english)->toContain('<span class="rd-cell-sub">default</span>')
        ->toContain('<span class="rd-cell-sub">TCK-42</span>');

    app()->setLocale('fa');

    $persian = businessListsHtml(Livewire::test(Organizations::class)->assertOk())
        .businessListsHtml(Livewire::test(SupportCases::class)->assertOk());

    // The isolate sits inside the second line of the cell. On the line itself, as the direction
    // of the block, it moved a Latin slug to the far end of a right-to-left cell.
    expect($persian)->toContain('<span class="rd-cell-sub"><bdi class="mytel-id">default</bdi></span>')
        ->toContain('<span class="rd-cell-sub"><bdi class="mytel-id">TCK-42</bdi></span>')
        ->not->toContain('<span class="rd-cell-sub" dir="ltr"');

    app()->setLocale('en');
});

it('shows no identifier of the business lists through an element of a forced direction', function () {
    // A technical value goes through Locale::identifier(): an island of its own direction in
    // Persian, the bare text everywhere else. What keeps `dir="ltr"` is a field that takes a
    // left-to-right value, and the block a secret is shown in.
    foreach (glob(resource_path('views/livewire/mytel/*.blade.php')) as $view) {
        preg_match_all('/<(?:span|td)[^>]*dir="ltr"/', (string) file_get_contents($view), $forced);

        expect($forced[0])->toBe([], basename($view));
    }
});

it('names the parent department and the ticket reference the way support staff do', function () {
    expect(__('mytel.parent_department', [], 'fa'))->toBe('بخش والد')
        ->and(__('mytel.ticket_ref', [], 'fa'))->toBe('کد پیگیری تیکت')
        ->and(__('mytel.search_cases', [], 'fa'))->toContain('کد پیگیری')
        ->and(__('mytel.search_cases', [], 'fa'))->not->toContain('مرجع تیکت');

    $world = Tenancy::world();
    $this->actingAs(Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR), 'web');
    app()->setLocale('fa');

    $departments = businessListsHtml(Livewire::test(Departments::class)->assertOk());
    $cases = businessListsHtml(Livewire::test(SupportCases::class)->call('create')->assertOk());

    expect($departments)->toContain('<th>بخش والد</th>')
        ->not->toContain('بخش بالادست')
        ->and($cases)->toContain('placeholder="'.SearchHint::placeholder(__('mytel.search_cases', [], 'fa')).'"')
        ->and($cases)->toContain('<label class="form-label" for="mt-case-ref">کد پیگیری تیکت</label>');

    app()->setLocale('en');
});

it('names the status filter of the support cases in the row', function () {
    $world = Tenancy::world();
    $this->actingAs(Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR), 'web');

    // Closed, "To do" on its own read as a task. The label travels with its select, so that the
    // one is never left at the end of a row without the other.
    $html = businessListsHtml(Livewire::test(SupportCases::class)->assertOk());

    expect($html)->toMatch(businessListsChain(
        '<div class="d-flex align-items-center gap-1 flex-grow-1 flex-sm-grow-0">',
        '<label class="form-label mb-0 text-nowrap" for="mt-case-status-filter">',
        __('common.status'),
        '</label>',
        '<select id="mt-case-status-filter" class="form-select rd-toolbar-filter" wire:model.live="status">',
    ));

    app()->setLocale('fa');

    expect(businessListsHtml(Livewire::test(SupportCases::class)->assertOk()))
        ->toContain('<label class="form-label mb-0 text-nowrap" for="mt-case-status-filter">وضعیت</label>');

    app()->setLocale('en');
});

it('keeps size, version and download count of a build apart on a Persian phone', function () {
    Storage::fake(ClientDownload::DISK);
    Storage::disk(ClientDownload::DISK)->put('stored-abc123.exe', 'binary-bytes');

    ClientDownload::create([
        'label' => 'Support client',
        'platform' => 'windows',
        'arch' => 'x86_64',
        'filename' => 'stored-abc123.exe',
        'original_name' => 'mytel-remote-setup-1.0.0.exe',
        'size' => 46 * 1024 * 1024,
        'version' => '1.0.0',
        'is_published' => true,
        'sort_order' => 0,
    ]);

    $this->actingAs(Tenancy::admin(), 'web');
    app()->setLocale('fa');

    $html = businessListsHtml(Livewire::test(ClientDownloadManager::class)->assertOk());

    // Each value an island of its own: set as one string, the unit of the size took the numbers
    // after it into its run and left the count apart from its word.
    expect($html)->toMatch(businessListsChain('<span class="rd-mini-sub">', '<bdi class="mytel-id">۴۶ مگابایت</bdi>', '·', '<bdi class="mytel-id">1.0.0</bdi>', '·', '۰ دانلود', '</span>'))
        ->toContain('منتشر'."\u{200C}".'شده')
        // The page title already names the card.
        ->not->toMatch(businessListsChain('<h2 class="header-title">', __('common.client_downloads'), '</h2>'));

    app()->setLocale('en');
});
