<?php

use App\Livewire\AddressBookManager;
use App\Livewire\DeviceList;
use App\Livewire\StrategyList;
use App\Livewire\TwoFactorSettings;
use App\Livewire\UserList;
use App\Models\AddressBook;
use App\Models\AddressBookRule;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\Strategy;
use App\Models\User;
use App\Models\UserGroup;
use App\Support\Label;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Livewire\Livewire;

/*
 * The fixes of the interface pass of 2026-12-21. A user who may not open a page
 * was sent to the overview without a word (UI-001); "Add rule" took a form
 * nobody had filled in, twice (UI-002); a device dialog, a validation message, a
 * console log row and a strategy review carried English on a Persian page
 * (UI-004 to UI-007); the key of the second step read from the right and was
 * typed in reverse (UI-008); the small controls of a phone were under 40 px
 * (UI-009); the mark of an error stayed under a field that had been filled
 * (UI-015). The numbers are those of the list of the pass.
 */

/** The two complete languages of the console. */
const INTERFACE_FIXES_LANGUAGES = ['en', 'fa'];

function interfaceFixesAdmin(string $locale = 'en'): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

function interfaceFixesBook(User $owner): AddressBook
{
    return AddressBook::create(['name' => 'Support queue', 'owner_user_id' => $owner->id, 'is_personal' => false]);
}

function interfaceFixesSheet(): string
{
    return str_replace("\r\n", "\n", File::get(public_path('assets/css/mytel.css')));
}

// ---------------------------------------------------------------- UI-001 ----

it('says why a signed-in user who may not open a page lands on the overview', function (string $locale, string $message) {
    app()->setLocale($locale);
    $user = User::factory()->create(['locale' => $locale]);

    // The bounce carries the reason in the session, in the language of the page.
    $this->actingAs($user)->get('/settings')
        ->assertRedirect(route('overview'))
        ->assertSessionHas('denied', $message);

    // The page it lands on prints it as an alert: nothing read the flash before.
    $this->actingAs($user)->withSession(['denied' => $message])->get(route('overview'))
        ->assertOk()
        ->assertSee('<div class="alert alert-warning" role="alert">', false)
        ->assertSee($message, false);
})->with([
    // Settings is one of the sections a delegated role may or may not open.
    'English' => ['en', 'That section is restricted.'],
    'Persian' => ['fa', 'آن بخش محدود است.'],
]);

it('prints the reason of every bounce, and nothing when nobody was sent back', function () {
    // The three middlewares that bounce flash the same key.
    foreach (['messages.section_restricted', 'messages.section_admin_only', 'mytel.error_organization_disabled'] as $key) {
        $this->actingAs(interfaceFixesAdmin())->withSession(['denied' => __($key)])->get(route('overview'))
            ->assertOk()
            ->assertSee('<div class="alert alert-warning" role="alert">', false)
            ->assertSee(e(__($key)), false);
    }

    $this->actingAs(interfaceFixesAdmin())->get(route('overview'))
        ->assertOk()
        ->assertDontSee(__('messages.section_restricted'), false)
        ->assertDontSee(__('messages.section_admin_only'), false);
});

// ---------------------------------------------------------------- UI-002 ----

it('asks for a choice when the form of a sharing rule is submitted untouched', function () {
    $admin = interfaceFixesAdmin();
    interfaceFixesBook($admin);

    Livewire::actingAs($admin)->test(AddressBookManager::class)
        ->call('openAddRule')
        ->assertSet('ruleSubjectType', '')
        ->assertSeeHtml('<option value="">'.e(__('address_books.choose_share_target')).'</option>')
        ->call('addRule')
        ->assertHasErrors(['ruleSubjectType' => 'required'])
        ->assertSet('modal', 'addRule')
        ->assertSee(__('address_books.choose_share_target'), false);

    // Nobody chose "everyone": no rule was written.
    expect(AddressBookRule::count())->toBe(0);
});

it('refuses a second sharing rule for the same subject', function () {
    $admin = interfaceFixesAdmin();
    interfaceFixesBook($admin);
    $other = User::factory()->create();
    // The subject of a rule is a group of users, never a group of devices.
    $group = UserGroup::forceCreate(['name' => 'Field team']);

    $component = Livewire::actingAs($admin)->test(AddressBookManager::class);
    $add = function (string $type, ?int $id = null, int $permission = AddressBookRule::PERM_READ) use ($component) {
        $component->call('openAddRule')->set('ruleSubjectType', $type);
        if ($id !== null) {
            $component->set('ruleSubjectId', $id);
        }

        return $component->set('rulePermission', $permission)->call('addRule');
    };

    $add('everyone')->assertHasNoErrors();
    $add('everyone')
        ->assertSee(__('address_books.already_shared_with_that'), false)
        ->assertSet('modal', 'addRule');
    expect(AddressBookRule::count())->toBe(1);

    // The message stands under the field that names the subject: here the user.
    $add('user', $other->id)->assertHasNoErrors();
    $add('user', $other->id)
        ->assertHasErrors(['ruleSubjectId'])
        ->assertSee(__('address_books.already_shared_with_that'), false);
    expect(AddressBookRule::count())->toBe(2);

    // The same group is refused too, and another permission is not a way round it.
    $add('group', $group->id)->assertHasNoErrors();
    $add('group', $group->id, AddressBookRule::PERM_FULL)->assertHasErrors(['ruleSubjectId']);
    expect(AddressBookRule::count())->toBe(3);
});

it('says that a sharing rule was added', function () {
    $admin = interfaceFixesAdmin();
    interfaceFixesBook($admin);

    Livewire::actingAs($admin)->test(AddressBookManager::class)
        ->assertDontSee(__('address_books.sharing_rule_added'), false)
        ->call('openAddRule')
        ->set('ruleSubjectType', 'everyone')
        ->call('addRule')
        ->assertHasNoErrors()
        ->assertSet('ruleSaved', true)
        ->assertSee(__('address_books.sharing_rule_added'), false);
});

// ---------------------------------------------------------------- UI-004 ----

it('names the levels of the strategy inspector in the language of the page', function (string $locale) {
    app()->setLocale($locale);
    $admin = interfaceFixesAdmin($locale);
    $group = DeviceGroup::create(['name' => 'Explained']);
    $device = Device::create([
        'rustdesk_id' => '981000011',
        'uuid' => 'ui-981000011',
        'hostname' => 'ui-pass-host',
        'status' => Device::STATUS_ACTIVE,
        'user_id' => $admin->id,
        'device_group_id' => $group->id,
    ]);

    $labels = [
        __('labels.strategy_level_device'),
        __('labels.strategy_level_user'),
        __('labels.strategy_level_device_group'),
        __('labels.misc_default_strategy'),
    ];

    expect(array_column(Strategy::explainFor($device->fresh())['steps'], 'label'))->toBe($labels);

    // The list under the strategy select of the dialog of the device.
    $html = Livewire::actingAs($admin)->test(DeviceList::class)->call('edit', $device->id)->html();

    expect($html)->toMatch('/<ul class="list-unstyled mb-0 mt-2 fs-13">(.*?)<\/ul>/s');

    preg_match('/<ul class="list-unstyled mb-0 mt-2 fs-13">(.*?)<\/ul>/s', $html, $list);

    foreach ($labels as $label) {
        expect($list[1])->toContain(e($label));
    }

    if ($locale !== 'en') {
        // An English word here is a label the model stored as it was.
        expect($list[1])->not->toContain('This device')->not->toContain('Device group')->not->toContain('Owner');
    }
})->with(INTERFACE_FIXES_LANGUAGES);

// ---------------------------------------------------------------- UI-005 ----

it('names the field of a validation message in the language of the page', function (string $locale) {
    app()->setLocale($locale);
    $admin = interfaceFixesAdmin($locale);
    interfaceFixesBook($admin);
    $protected = User::factory()->create(['locale' => $locale]);
    $protected->forceFill(['totp_enabled' => true])->save();

    // What the validator says of a required field: the sentence of the language and
    // the name of the field from its catalog (validation.attributes), never a word
    // set by hand in the component.
    $required = fn (string $field) => __('validation.required', ['attribute' => __('validation.attributes.'.$field)]);

    Livewire::actingAs($admin)->test(AddressBookManager::class)
        ->call('openNewBook')->call('createBook')->assertHasErrors(['bookName' => $required('bookName')])
        ->call('openAddTag')->call('addTag')->assertHasErrors(['tagName' => $required('tagName')])
        ->call('openAddRule')->call('addRule')->assertHasErrors(['ruleSubjectType' => $required('ruleSubjectType')]);

    Livewire::actingAs($admin)->test(StrategyList::class)
        ->call('create')->call('save')->assertHasErrors(['formName' => $required('formName')]);

    Livewire::actingAs($protected)->test(TwoFactorSettings::class)
        ->call('disable')->assertHasErrors(['disablePassword' => $required('disablePassword')]);

    if ($locale !== 'en') {
        expect($required('bookName'))->not->toMatch('/[A-Za-z]/', 'The name of the field is still in Latin letters.')
            ->and($required('disablePassword'))->not->toMatch('/[A-Za-z]/');
    }
})->with(INTERFACE_FIXES_LANGUAGES);

it('names every field the three forms validate in both catalogs', function () {
    // The names come from the catalogs now: a field without one would fall back to
    // the name of its property (bookName).
    foreach (INTERFACE_FIXES_LANGUAGES as $locale) {
        foreach (['bookName', 'bookNote', 'bookPassword', 'tagName', 'tagColor', 'ruleSubjectType', 'ruleSubjectId', 'rulePermission', 'formName', 'formNote', 'disablePassword'] as $field) {
            expect(Lang::has('validation.attributes.'.$field, $locale, false))->toBeTrue("$locale has no name for $field.");

            if ($locale !== 'en') {
                expect(Lang::get('validation.attributes.'.$field, [], $locale))->not->toMatch('/[A-Za-z]/', "The Persian name of $field is in Latin letters.");
            }
        }
    }
});

// ---------------------------------------------------------------- UI-006 ----

it('names the action of a console log row in the language of the page and keeps a code it does not know', function (string $locale, string $created, string $updated) {
    app()->setLocale($locale);
    $admin = interfaceFixesAdmin($locale);
    $this->actingAs($admin);

    ConsoleAudit::record('user.create', 'Created user technician.jane', 'user', 'technician.jane');
    ConsoleAudit::record('address-book.update', 'Updated address book Support queue', 'address-book', 'Support queue');
    ConsoleAudit::record('thing.unknown', 'A code no catalog knows', 'user', 'x');

    $badge = fn (string $code, string $name) => '<span class="badge bg-secondary-subtle text-secondary" title="'.$code.'">'.e($name).'</span>';

    $this->get(route('logs.console'))->assertOk()
        ->assertSee($badge('user.create', $created), false)
        ->assertSee($badge('address-book.update', $updated), false)
        // The code is the hint of the badge, and what a badge without a name shows.
        ->assertSee($badge('thing.unknown', 'thing.unknown'), false);

    if ($locale !== 'en') {
        // The filter already named the actions; the badge wrote the code.
        $this->get(route('logs.console'))->assertOk()
            ->assertDontSee('>user.create</span>', false)
            ->assertDontSee('>address-book.update</span>', false);
    }

    // The page of a user lists its recent actions the same way.
    $this->get(route('users.show', ['user' => $admin->id]))->assertOk()
        ->assertSee('title="user.create"', false)
        ->assertSee($created, false);
})->with([
    'English' => ['en', 'User created', 'Address book updated'],
    'Persian' => ['fa', 'ساخت کاربر', 'به‌روزرسانی دفترچه آدرس'],
]);

// ---------------------------------------------------------------- UI-007 ----

it('shows the impact review of a strategy in the language of the page', function (string $locale, string $enabled, string $no, string $yes) {
    app()->setLocale($locale);
    $admin = interfaceFixesAdmin($locale);

    $html = Livewire::actingAs($admin)->test(StrategyList::class)
        ->call('create')
        ->set('formName', 'UI probe strategy')
        ->set('formEnforce', true)
        ->set('formConfirmationTimeout', 30)
        ->call('save')
        ->assertSet('previewing', true)
        ->html();

    // Every row of the review: the names are those of the editor, and yes and no
    // come from the catalog.
    foreach ([__('common.name'), $enabled, __('strategies.enforce'), __('strategies.confirmation_timeout_minutes')] as $label) {
        expect($html)->toContain('<td>'.e($label).'</td>');
    }

    expect($html)->toContain('<td>'.$no.'</td><td>'.$yes.'</td>');

    if ($locale !== 'en') {
        // "Name", "Enabled" and "No" were written out in English on the Persian page.
        expect($html)->not->toContain('<td>Name</td>')
            ->not->toContain('<td>Enabled</td>')
            ->not->toContain('<td>Enforce</td>')
            ->not->toContain('<td>No</td>');
    }
})->with([
    'English' => ['en', 'Enabled', 'No', 'Yes'],
    'Persian' => ['fa', 'فعال', 'خیر', 'بله'],
]);

it('names the level that won for a device of the review as the inspector of a device does', function () {
    // The sample of affected devices wrote its level out of the code (device_group).
    app()->setLocale('fa');

    foreach (['device', 'user', 'device_group', 'default'] as $level) {
        expect(Label::get('strategy_level', $level, $level))->not->toBe($level);
    }
});

// ---------------------------------------------------------------- UI-008 ----

it('sets the key of the second step as a left-to-right island, in the markup and in the sheet', function () {
    $html = Livewire::actingAs(User::factory()->create())->test(TwoFactorSettings::class)->call('startSetup')->html();

    expect($html)->toContain('<span class="rd-mono rd-secret-text" id="tf-secret" dir="ltr">');

    // The class is the island by itself, as a code chip is: the start of its line is
    // the left whatever the page inherits, and it never follows the page's direction.
    expect(interfaceFixesSheet())->toContain('.rd-secret-text {
    flex: 1 1 auto;
    min-width: 0;
    font-size: var(--mytel-text-md);
    line-height: 1.6;
    color: var(--mytel-text);
    direction: ltr;
    unicode-bidi: isolate;
    text-align: start;
}');
});

it('keeps the recovery codes and the one-time token left to right, as the key now is', function () {
    // The other two machine values a user reads off the page. Both were islands before
    // this pass and stay so: a code chip by the theme, a field by the overlay.
    $overlay = str_replace("\r\n", "\n", File::get(public_path('assets/css/mytel-rtl.css')));

    expect(interfaceFixesSheet())->toContain('.rd-codechip, .mytel-code {
    direction: ltr;
    unicode-bidi: isolate;
}')
        ->and($overlay)->toContain(':where([dir="rtl"]) :is(.mytel-code, .rd-codechip, .mytel-quick-field .form-control) {
    text-align: start;
}')
        ->toContain(':where([dir="rtl"]) :is(input:not([type]), input[type="text"], input[type="tel"], input[type="password"], textarea):not([dir]) {
    unicode-bidi: plaintext;
}');
});

// ---------------------------------------------------------------- UI-009 ----

/** The rules of the tap targets: from their marker to the end of the block of the phone. */
function interfaceFixesTapTargetRules(): string
{
    $css = interfaceFixesSheet();
    $marker = '/* The tap targets of the interface pass of 2026-12-21.';
    $start = strpos($css, $marker);

    // They stand in the block of the phone, right after the rules of its action strip
    // (the four spaces in front are those of the line of the marker).
    $before = "    .rd-mini-acts > .text-danger:not(:first-child) {\n        margin-inline-start: 0.25rem;\n    }\n\n    ";

    expect($start)->toBeInt()
        ->and(substr($css, $start - strlen($before), strlen($before)))->toBe($before);

    return substr($css, $start, strpos($css, "\n}", $start) - $start);
}

it('gives the small controls of a phone a hit area of at least 40 px and keeps the desktop as it was', function () {
    $rules = interfaceFixesTapTargetRules();

    // Placed with logical properties only: the sheet stands at the same sides in both directions.
    expect($rules)->not->toMatch('/(^|[\s;{])(margin|padding|inset|border)-(left|right)\b/')
        ->not->toMatch('/\b(left|right)\s*:/')
        ->not->toMatch('/text-align:\s*(left|right)\b/')

        // The box that selects a device: a sheet 13 px out around its 17 px.
        ->toContain('.rd-check-hit {
        position: relative;
        display: inline-flex;
        flex: none;
    }

    .rd-check-hit::before {
        content: "";
        position: absolute;
        inset: -13px;
    }')
        // The two links of a row: 12 px of air above and below the text of each.
        ->toContain('.rd-mini a.rd-mini-title,
    .rd-mini a.rd-mini-sub {
        padding-block: 0.75rem;
    }')
        // The lock-up of the brand in the top bar: 8 px out above and below its 28 px.
        ->toContain('.rd-topbar-logo .mytel-brand::after {
        content: "";
        position: absolute;
        inset-block: -8px;
        inset-inline: 0;
    }')
        // The close of a dialog: 7 px out around its 31 px.
        ->toContain('.modal-header .btn-close::before {
        content: "";
        position: absolute;
        inset: -7px;
    }')
        // The close of the drawer: 11 px out on both sides of its 22 px.
        ->toContain('.rd-sidebar-close::before {
        content: "";
        position: absolute;
        inset-block: 0;
        inset-inline: -11px;
    }')
        // The items of the menus of the top bar: 44 px, and the longest menu scrolls.
        ->toContain('.rd-topbar .dropdown-menu .dropdown-item {
        min-height: 44px;
    }')
        ->toContain('overflow-y: auto;');
});

it('wraps the box that selects a device in the label that stands around it', function () {
    Device::create(['rustdesk_id' => '981000012', 'uuid' => 'ui-981000012', 'hostname' => 'ui-pass-host-2', 'status' => Device::STATUS_ACTIVE]);

    $html = Livewire::actingAs(interfaceFixesAdmin())->test(DeviceList::class)->html();

    // The sheet is a pseudo-element, and an input has none: the label carries it.
    expect($html)->toMatch('/<label class="rd-check-hit">\s*<input type="checkbox" class="form-check-input m-0" value="\d+"/')
        ->not->toContain('form-check-input flex-shrink-0 m-0');
});

// --------------------------------------------------------------- UI-015 ----

it('withdraws the error of a required field of the user form as soon as the field is filled', function () {
    // What the empty submit says of a field; after an update no rule ran, so the
    // errors that remain are told by their message.
    $required = fn (string $field) => __('validation.required', ['attribute' => __('validation.attributes.'.$field)]);

    $form = Livewire::actingAs(interfaceFixesAdmin())->test(UserList::class)
        ->call('create')
        ->call('save')
        ->assertHasErrors(['username' => 'required', 'password' => 'required']);

    // Leaving a field with a value in it withdraws its own error and no other.
    $form->set('username', 'technician.jane')
        ->assertHasNoErrors('username')
        ->assertHasErrors(['password' => $required('password')]);

    $form->set('password', 'Str0ng-passw0rd!')
        ->assertHasNoErrors(['username', 'password']);

    // A field that stays empty keeps its mark: the empty submit sets both again,
    // and an update that leaves the username empty withdraws nothing.
    $form->call('create')->call('save')->assertHasErrors(['username' => 'required', 'password' => 'required'])
        ->set('username', '')->assertHasErrors(['username' => $required('username'), 'password' => $required('password')]);
});

it('binds the two required fields of the user form live on blur', function () {
    // A deferred field reaches the server with the next submit only: before that no
    // hook could clear the error. The binding of the fields is read from the form.
    $html = Livewire::actingAs(interfaceFixesAdmin())->test(UserList::class)->call('create')->html();

    foreach (['username', 'password'] as $field) {
        expect($html)->toContain('wire:model.live.blur="'.$field.'"')
            ->not->toContain('wire:model="'.$field.'"')
            ->not->toContain('wire:model.live="'.$field.'"');
    }
});
