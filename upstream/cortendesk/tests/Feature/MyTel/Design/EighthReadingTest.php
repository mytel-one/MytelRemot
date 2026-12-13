<?php

use App\Livewire\AddressBookManager;
use App\Livewire\BackupManager;
use App\Livewire\InvitationManager;
use App\Livewire\SettingsPage;
use App\Livewire\UserList;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/*
 * The eighth reading: what six second readers found in 231 shots of the seventh
 * pass (the pages of the sign-in and their mail, the settings tabs, the English
 * dialogs, the Persian dialogs and the Persian states of a phone). Twenty of
 * their findings were faults of the page and are settled here: a field drawn in
 * the red of an error for a message that was not about it, a call to action that
 * was not a link, three marks that point with the flow and were not mirrored, two
 * cards of one tab that ended at two places, two columns that did not step with
 * each other, an account chip past the edge of the content, a piece of code
 * without a ground in the dark theme, a word of a column that was not the one of
 * its tag, a colour control as the browser draws it, a box of groups that showed
 * bare lines, a deletion confirmed with the button of every safe action, a dialog
 * that cut the name of the brand, a mark at the end of its name, a label over an
 * empty list, the chip of a book laid out from the left with a name in Latin
 * letters, what the phone did to the heads of a table, the switch of a strategy,
 * the clear box of a search and the cards of the address books, and an apostrophe
 * written two ways. Ten findings did not hold, and three are notes for the owner
 * (docs/DESIGN_REVIEW.md, section 10).
 */

function eighthReadingAdmin(string $locale = 'en'): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

// --- The sign-in card after a link that is no good -----------------------------

it('leaves the field of the username as it was after a reset link that is no good', function () {
    Setting::put('smtp_enabled', '1');
    Setting::put('smtp_host', 'smtp.example.com');
    Setting::put('smtp_from_address', 'console@example.com');
    app()->setLocale('en');

    // The message is filed under a key of its own. Under the name of the field the card
    // drew that field in the red of an error, though the visitor had typed nothing.
    $this->get(route('password.reset', ['token' => 'rst_nonsense']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('reset_link')
        ->assertSessionDoesntHaveErrors(['username']);

    // The card says what is wrong and offers the way to ask for another link, as a link.
    $this->followingRedirects()->get(route('password.reset', ['token' => 'rst_nonsense']))
        ->assertOk()
        ->assertSee('That reset link is invalid or has expired.', false)
        ->assertSee('<a href="'.route('password.request').'" class="alert-link">Request a new one</a>', false)
        ->assertDontSee('class="form-control is-invalid" type="text" id="username"', false);
});

it('keeps the two parts of the message in every language of the console', function () {
    foreach (File::directories(lang_path()) as $directory) {
        $file = $directory.DIRECTORY_SEPARATOR.'messages.php';
        if (! is_file($file)) {
            continue;
        }

        $messages = include $file;

        // The first part ends the message; the second is the words of a link and takes no full stop.
        expect($messages)->toHaveKey('reset_invalid')->toHaveKey('reset_request_new')
            ->and($messages['reset_invalid'])->toMatch('/[.。]$/u')->not->toContain($messages['reset_request_new'])
            ->and($messages['reset_request_new'])->toMatch('/\S$/u')->not->toMatch('/[.。]$/u');
    }

    app()->setLocale('fa');
    expect(__('messages.reset_invalid'))->toBe('لینک بازنشانی گذرواژه معتبر نیست یا منقضی شده است.')
        ->and(__('messages.reset_request_new'))->toBe('لینک جدیدی درخواست کنید');
});

it('writes the apostrophe of the English strings one way', function () {
    // Two sentences carried the curved form among hundreds that carry the straight one.
    foreach (File::allFiles(lang_path('en')) as $file) {
        expect(file_get_contents($file->getPathname()))->not->toContain('’');
    }
});

// --- The right-to-left sheet ---------------------------------------------------

it('mirrors the mail, the door of a sign-out and the following user on a right-to-left page', function () {
    $sheet = File::get(public_path('assets/css/mytel-rtl.css'));

    expect($sheet)->toMatch('/\.ri-login-box-line, \.ri-mail-send-line, \.ri-logout-box-line, \.ri-user-follow-line\) \{\s*display: inline-block;\s*transform: scaleX\(-1\);/s');
});

it('keeps a search field in the direction of the page, so that its box for clearing stands at its end', function () {
    $sheet = File::get(public_path('assets/css/mytel-rtl.css'));

    // A search took the direction of its first strong letter like a note. A query in
    // Latin letters then went to the far end of the field, glued to the box that clears it.
    expect($sheet)->toContain(':where([dir="rtl"]) :is(input:not([type]), input[type="text"], input[type="tel"], input[type="password"], textarea):not([dir]) {')
        ->not->toContain('input[type="text"], input[type="search"]');
});

// --- The settings tabs -----------------------------------------------------------

it('gives the card of the two factors the whole width, as the list of the tokens under it', function () {
    app()->setLocale('en');
    $page = Livewire::actingAs(eighthReadingAdmin())->test(SettingsPage::class)->set('tab', 'security')->html();

    $at = strpos($page, '<h2 class="card-title mb-0">Two-factor authentication</h2>');
    $column = strrpos(substr($page, 0, $at), '<div class="col-');

    expect($column)->not->toBeFalse()
        ->and(substr($page, $column, 20))->toBe('<div class="col-12">');
});

it('makes the two columns of the backups tab step with each other', function () {
    app()->setLocale('en');
    $html = Livewire::actingAs(eighthReadingAdmin())->test(BackupManager::class)->html();
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($html)->toContain('<div class="row rd-stepcols">')
        ->and($theme)->toMatch('/\.rd-stepcols \{[^}]*display: grid;[^}]*grid-template-columns: minmax\(0, 7fr\) minmax\(0, 5fr\);/s')
        ->toMatch('/\.rd-stepcols > \* \{[^}]*grid-template-rows: subgrid;/s')
        ->toMatch('/\.rd-stepcols > \* > form \{[^}]*grid-template-rows: subgrid;/s')
        ->toMatch('/\.rd-stepcols \.card \{[^}]*margin-bottom: 0;/s');
});

it('brings the end of the top bar to the edge of the content', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.rd-topbar-inner \{[^}]*padding-inline: 1rem 2\.125rem;/s');
});

it('marks the chip of a piece of code in the dark theme', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toContain('[data-bs-theme="dark"] code:not(pre code) {')
        ->toMatch('/\[data-bs-theme="dark"\] code:not\(pre code\) \{[^}]*background: rgba\(255, 255, 255, 0\.08\);/s');
});

// --- The dialogs ----------------------------------------------------------------

it('draws the field that takes any other colour as the last of the round swatches', function () {
    app()->setLocale('en');

    expect(AddressBookManager::isPaletteColor('#0a67ff'))->toBeTrue()
        ->and(AddressBookManager::isPaletteColor('#123456'))->toBeFalse();

    $component = Livewire::actingAs(eighthReadingAdmin())->test(AddressBookManager::class);
    $html = $component->call('openAddTag')->html();

    // The eight swatches come first; the field is inside the one that follows them.
    $last = strrpos($html, '<button type="button" class="rd-swatch"');
    $field = strpos($html, '<label class="rd-swatch rd-swatch-custom ');

    expect($last)->not->toBeFalse()
        ->and($field)->not->toBeFalse()
        ->toBeGreaterThan($last)
        ->and($html)->toContain('<input type="color" id="ab-tag-color" class="rd-color-field" wire:model="tagColor">')
        ->toContain('title="Other color…" data-current="0"')
        ->not->toContain('form-control-color');

    // A colour of its own is marked on that swatch.
    $own = $component->set('tagColor', '#123456')->html();

    expect($own)->toContain('title="Other color…" data-current="1"');

    app()->setLocale('fa');
    expect(__('address_books.other_color'))->toBe('رنگ دیگر…');

    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.rd-swatch-custom::before \{[^}]*background: conic-gradient\(/s')
        ->toMatch('/\.rd-swatch-custom\[data-current="1"\] \{/');
});

it('sets no name over the tags of an entry where the book has none', function () {
    $source = File::get(resource_path('views/livewire/address-book-manager.blade.php'));

    // A name with only a sentence under it, and no control, read as a field that was missing.
    expect($source)->toContain("@if (\$tags->isNotEmpty())\n                                    <label class=\"form-label d-block\">{{ __('address_books.tags') }}</label>\n                                @endif");
});

it('gives the groups of an invitation a box of check boxes', function () {
    app()->setLocale('en');
    UserGroup::create(['name' => 'Support engineers']);

    $html = Livewire::actingAs(eighthReadingAdmin())->test(InvitationManager::class)->call('create')->html();

    // As a list of the browser the groups stood as bare lines in an empty box.
    expect($html)->toContain('role="group" aria-labelledby="inv-user-groups-label"')
        ->toContain('<input class="form-check-input" type="checkbox" id="inv-ug-')
        ->toContain('wire:model="user_group_ids">')
        ->toContain('<label class="form-check-label" for="inv-ug-')
        ->not->toContain(' multiple ');
});

it('draws every confirmation of a deletion in red, as the one of a device is', function () {
    app()->setLocale('en');
    $admin = eighthReadingAdmin();
    User::factory()->create(['username' => 'somebody']);

    // The one dialog keeps the words of its two states.
    $this->actingAs($admin)->get(route('users'))
        ->assertOk()
        ->assertSee('<h2 class="modal-title" id="rd-confirm-title" data-plain-title="Please confirm">Please confirm</h2>', false)
        ->assertSee('<button type="button" class="btn btn-primary rd-confirm-yes" data-plain-text="Confirm" data-delete-text="Delete">Confirm</button>', false);

    // In the list of the users: both ways of asking to delete carry the tone (the table
    // and the list of cards), and nothing else in the list carries it. The signed-in
    // account is not offered its own deletion.
    $html = Livewire::actingAs($admin)->test(UserList::class)->html();
    $others = User::count() - 1;

    expect(preg_match_all('/wire:confirm="Delete user [^"]*" data-rd-confirm="delete"/', $html))
        ->toBe(2 * $others)
        ->and(preg_match_all('/data-rd-confirm="delete"/', $html))->toBe(2 * $others);

    // Every list of the console: a question that begins with the word of deletion carries the tone.
    foreach (File::allFiles(resource_path('views/livewire')) as $file) {
        $source = file_get_contents($file->getPathname());

        expect(substr_count($source, "mytel.confirm_delete') }}\""))
            ->toBe(substr_count($source, "mytel.confirm_delete') }}\" data-rd-confirm=\"delete\""));
    }

    $script = File::get(public_path('assets/js/shell.js'));

    expect($script)->toContain("var deleting = tone === 'delete';")
        ->toContain("yes.classList.toggle('btn-danger', deleting);")
        ->toContain("el.getAttribute('data-rd-confirm') || ''");
});

// --- The states of a phone -------------------------------------------------------

it('sets the switch of a strategy in the middle of its title and keeps the names of the columns of its compliance on one line', function () {
    $source = File::get(resource_path('views/livewire/strategy-list.blade.php'));
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($source)->toContain('<label class="form-check form-switch mb-0 flex-shrink-0 d-flex align-items-center py-3 my-n3 pe-2 align-self-center"')
        ->toContain('mb-0 rd-nowrap-head')
        ->and($theme)->toMatch('/\.rd-nowrap-head th \{\s*white-space: nowrap;/s');
});

it('puts the chip and the buttons of the card of an address book at the end on a phone', function () {
    $source = File::get(resource_path('views/livewire/address-book-manager.blade.php'));
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($source)->toContain('<div class="rd-book-head">')
        ->toContain('<div class="d-flex gap-2 ms-auto rd-book-acts">')
        ->and($theme)->toMatch('/\.rd-book-head \{\s*flex: 0 0 100%;/s')
        ->toMatch('/\.rd-book-head \.header-title \.badge \{\s*margin-inline-start: auto;/s');
});

it('draws the chip of an address book in the direction of the page, whatever the script of its name', function () {
    $source = File::get(resource_path('views/livewire/device-detail.blade.php'));

    // As one run of text, a name in Latin letters laid the whole chip out from the left:
    // the mark at its left end and the button that removes at its right.
    expect($source)->toContain('<span class="badge bg-secondary-subtle text-secondary me-1 mb-1 d-inline-flex align-items-center gap-1">')
        ->toContain('<i class="ri-contacts-book-2-line"></i><bdi>{{ $book->is_personal');
});

// --- The last reader: the Persian dialogs in the dark theme ----------------------

it('keeps the widest dialog clear of the side menu', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/@media \(min-width: 1280px\) \{\s*html\[data-rd-sidebar="expanded"\] \.modal:has\(> \.modal-xl\) \{\s*padding-inline-start: var\(--rd-sidebar-width\);/s');
});

it('sets the mark of the one button whose name is Latin in every language at its start, as the marks of the buttons beside it', function () {
    $source = File::get(resource_path('views/livewire/device-detail.blade.php'));

    expect($source)->toContain('class="btn btn-sm btn-outline-light d-inline-flex align-items-center"')
        ->toContain('<i class="ri-links-line me-1"></i>{{ __(\'devices.rustdesk\') }}');
});

it('does not name the column of the devices a strategy is applied on with the word of its tag "enforced"', function () {
    app()->setLocale('fa');

    // One word served a tag that was set and a column that showed a dash in the same row.
    expect(__('strategies.in_force_on'))->toBe('اعمال‌شده روی')
        ->and(__('strategies.enforced'))->not->toBe(__('strategies.in_force_on'));
});
