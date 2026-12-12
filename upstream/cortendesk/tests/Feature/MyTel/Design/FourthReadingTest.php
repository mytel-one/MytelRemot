<?php

use App\Livewire\RoleList;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/*
 * The fourth reading: what a reader of the shots of the third pass saw at the
 * edge of a row. A sheet cannot tell where a row wraps, so nothing that stands
 * between two things may be drawn on the start of the second of them; a sheet
 * stops where the padding of its box begins; and a line that takes the
 * direction of its first strong character must not be given a mark for that
 * character.
 */

// --- the sidebar ----------------------------------------------------------------

it('ends the sheet of the menu at the edge of the menu, solid under its mark', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $shell = File::get(public_path('assets/js/shell.js'));

    expect($theme)->toMatch('/\.rd-sidebar-scroll \{[^}]*margin-bottom: 1\.5rem;[^}]*padding-block: 0;/s')
        ->not->toContain('padding-block: 0 1.5rem;')
        ->toMatch('/\.rd-sidebar-scroll > \.rd-scrollcue \{[^}]*linear-gradient\(to bottom, transparent,[^}]*50%\);\s*\}/s')
        ->and($shell)->toContain("sheet.classList.add('rd-scrollcue-mark')");
});

// --- the actions of a strategy --------------------------------------------------

it('leaves no rule on the actions of a strategy that can stand for nothing at the start of a row', function () {
    $view = File::get(resource_path('views/livewire/strategy-list.blade.php'));

    expect($view)->toContain('d-flex flex-wrap justify-content-end column-gap-3 row-gap-1')
        ->toContain('class="text-danger ms-1"')
        ->not->toContain('border-start ps-2');
});

// --- the address books ----------------------------------------------------------

it('gives the name of a book an island of its own after the mark of the row', function () {
    $view = File::get(resource_path('views/livewire/address-book-manager.blade.php'));
    $overlay = File::get(public_path('assets/css/mytel-rtl.css'));

    expect($view)->toContain('<i class="ri-contacts-book-2-line me-1"></i><bdi>{{ $b->name }}</bdi>')
        ->toContain('<i class="ri-user-line me-1"></i><bdi>')
        ->and($overlay)->toContain(':where([dir="rtl"]) .text-truncate:not(:has([dir], bdi)) {');
});

// --- dialogs and the tiles of the device page ----------------------------------

it('gives the sheet after the body of a dialog the height and the mark of the menu', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $shell = File::get(public_path('assets/js/shell.js'));

    expect($theme)->toMatch('/\.modal-body \+ \.rd-scrollcue \{[^}]*height: 2\.25rem;[^}]*margin-top: -2\.25rem;[^}]*50%\);\s*\}/s')
        ->toContain('.modal-body + .rd-scrollcue-mark {')
        ->and($shell)->toContain("box.classList.contains('rd-sidebar-scroll') || after");
});

it('dims the page behind a dialog of the devices page as behind every other dialog, in each theme', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.modal-backdrop \{[^}]*--bs-backdrop-opacity: 0\.62;/s')
        ->toMatch('/html\[data-bs-theme="light"\] \.modal-backdrop \{[^}]*--bs-backdrop-opacity: 0\.5;/s')
        ->toMatch('/\.modal\.rd-scrim::before \{[^}]*opacity: 0\.62;/s')
        ->toMatch('/html\[data-bs-theme="light"\] \.modal\.rd-scrim::before \{[^}]*opacity: 0\.5;/s');
});

it('lets the line of the action of a tile give before the tile runs over its edge', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $view = File::get(resource_path('views/livewire/device-detail.blade.php'));

    expect($theme)->toMatch('/:root \.rd-dd-tile-action \{[^}]*flex: 0 1 auto;[^}]*text-overflow: ellipsis;/s')
        ->and($view)->toContain('rd-dd-tile-action ms-auto" title="{{ __(\'shares.new_share\') }}"');
});

// --- the share page -------------------------------------------------------------

it('gives the share page the mark of the tab in every form the other pages have it', function () {
    $view = File::get(resource_path('views/share.blade.php'));

    expect($view)->toContain('rel="icon" type="image/png" sizes="192x192" href="{{ \App\Support\Asset::url(\'assets/images/brand/icon-192.png\') }}"')
        ->toContain('rel="apple-touch-icon" href="{{ \App\Support\Asset::url(\'assets/images/brand/apple-touch-icon.png\') }}"');
});

// --- the editor of a role -------------------------------------------------------

it('shows a built-in role in its editor in the language of the page, and keeps what is stored when the two fields come back as they were shown', function () {
    SystemRoles::ensure();
    $admin = User::factory()->admin()->create();
    $role = Role::where('name', SystemRoles::ADMINISTRATOR)->firstOrFail();
    $storedName = $role->name;
    $storedDescription = (string) $role->description;

    app()->setLocale('fa');
    $shownName = __('roles.system_administrator');
    expect($shownName)->not->toBe($storedName);

    Livewire::actingAs($admin)
        ->test(RoleList::class)
        ->call('edit', $role->id)
        ->assertSet('name', $shownName)
        ->assertSet('description', __('roles.system_administrator_description'))
        ->set('permissions', ['device' => 'rw'])
        ->call('save')
        ->assertHasNoErrors();

    $role->refresh();

    expect($role->name)->toBe($storedName)
        ->and($role->description)->toBe($storedDescription)
        ->and($role->systemDefinition())->not->toBeNull()
        ->and(data_get($role->permissions, 'device'))->toBe('rw');

    app()->setLocale('en');
});

it('stores a name or a text the administrator types over the ones of the catalog', function () {
    SystemRoles::ensure();
    $admin = User::factory()->admin()->create();
    $role = Role::where('name', SystemRoles::TECHNICIAN)->firstOrFail();

    app()->setLocale('fa');

    Livewire::actingAs($admin)
        ->test(RoleList::class)
        ->call('edit', $role->id)
        ->assertSet('name', __('roles.system_technician'))
        ->set('name', 'Desk one')
        ->set('description', '')
        ->call('save')
        ->assertHasNoErrors();

    $role->refresh();

    expect($role->name)->toBe('Desk one')
        ->and($role->description)->toBeNull()
        ->and($role->systemDefinition())->toBeNull();

    app()->setLocale('en');
});

// --- what the last readers of the shots saw -------------------------------------

it('spreads the lock-up and the tools of a guest page to the two ends of the row on a phone', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.mytel-auth-mobile-brand \{[^}]*justify-content: space-between;[^}]*width: 100%;/s');
});

it('sets the mark of a sheet in a pill of its own, and fades the top edge of a menu scrolled away from its start', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $shell = File::get(public_path('assets/js/shell.js'));

    expect($theme)->toContain('.rd-scrollcue-mark > i {')
        ->toContain('.modal-body + .rd-scrollcue-mark > i {')
        ->toMatch('/\.rd-sidebar-scroll\.rd-past-start::before \{[^}]*position: sticky;[^}]*top: 0;/s')
        ->and($shell)->toContain("box.classList.toggle('rd-past-start', box.scrollTop > 2)");
});

it('underlines the words that can be pressed in the actions of a row, and not the mark that opens the details', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toContain(':root td.rd-rowact a:not(:has(> i:only-child)) {')
        ->toContain('text-underline-offset: 0.22em;');
});

it('keeps the dot that parts the values of a device cell on the line of the value before it', function () {
    $view = File::get(resource_path('views/livewire/device-list.blade.php'));

    expect($view)->toContain('implode("\u{00A0}· ", $subParts)');
});

it('leaves a count of none out of the strategies table, and a dash where nothing is assigned', function () {
    $view = File::get(resource_path('views/livewire/strategy-list.blade.php'));

    expect($view)->toContain('@if ($strategy->devices_count)<span class="text-nowrap">')
        ->toContain('@unless ($strategy->devices_count || $strategy->users_count || $strategy->device_groups_count)<span class="text-muted">—</span>@endunless')
        ->toContain('@if ($strategy->resolved_devices_count)<span class="badge bg-info-subtle text-info">')
        ->not->toContain('۰');
});

it('keeps the six actions of a card on one row of a phone', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.rd-mini-acts:has\(> :nth-child\(6\):last-child\) \{[^}]*justify-content: space-between;[^}]*gap: 0;/s')
        ->toMatch('/@media \(max-width: 375\.98px\) \{\s*\.rd-mini-acts:has\(> :nth-child\(6\):last-child\) > \.rd-iconbtn \{[^}]*width: 40px;/s');
});

it('offers the CSV of every log page as a secondary action, as the connection log and the devices page do', function () {
    foreach (['alarm-log-list', 'connection-log', 'console-audit-list', 'file-transfer-log', 'login-log-list'] as $page) {
        $view = File::get(resource_path("views/livewire/{$page}.blade.php"));

        expect($view)->toContain('<button type="button" class="btn btn-outline-light" wire:click="export">')
            ->not->toContain('btn-primary" wire:click="export"');
    }
});
