<?php

use App\Livewire\ApiTokenManager;
use App\Livewire\BackupManager;
use App\Livewire\DeviceList;
use App\Livewire\GroupList;
use App\Livewire\SettingsPage;
use App\Livewire\TwoFactorSettings;
use App\Models\ApiToken;
use App\Models\Device;
use App\Models\User;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/*
 * The seventh reading: what two second readers found in the shots of the sixth pass.
 * They read the English dialogs and the settings tabs in the three variants. Eight of
 * their ten findings were faults of the page and are settled here: the names of three
 * fields of the single sign-on tab, the name of a button that came out on two lines,
 * a list of six columns squeezed into seven twelfths of the page, a list wider than
 * its box, a label stuck to the field above it, a code that began 30 px inside the
 * card, the file control of the browser on the Persian page, and a menu that rested
 * through the middle of an entry.
 */

function seventhReadingAdmin(string $locale = 'en'): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

/** The settings component on one of its tabs, as its markup comes out. */
function seventhReadingSettings(string $tab, string $locale = 'en'): string
{
    app()->setLocale($locale);

    return Livewire::actingAs(seventhReadingAdmin($locale))->test(SettingsPage::class)->set('tab', $tab)->html();
}

// --- The single sign-on tab ---------------------------------------------------

it('names each field of the advanced block of the single sign-on tab after itself, in English', function () {
    $page = seventhReadingSettings('sso');
    app()->setLocale('en');

    expect($page)->toContain('<h3 class="form-label mb-2">Advanced</h3>')
        ->toContain('<label class="form-label" for="oidcScopes">Scopes requested from the provider</label>')
        ->toContain('<label class="form-label" for="oidcButtonLabel">Label for the login-page button</label>')
        ->toContain('<label class="form-label" for="oidcPublicBaseUrl">Browser-facing provider URL</label>')
        // Each name stands over its own field, and each field keeps the direction of what it takes.
        ->toContain('<label class="form-label" for="oidcScopes">Scopes requested from the provider</label>')
        ->toMatch('/for="oidcScopes">[^<]*<\/label>\s*<input type="text" id="oidcScopes" class="form-control" dir="ltr" wire:model="oidcScopes"/')
        ->toMatch('/for="oidcButtonLabel">[^<]*<\/label>\s*<input type="text" id="oidcButtonLabel" class="form-control" wire:model="oidcButtonLabel"/')
        ->toMatch('/for="oidcPublicBaseUrl">[^<]*<\/label>\s*<input type="text" id="oidcPublicBaseUrl" class="form-control" dir="ltr" wire:model="oidcPublicBaseUrl"/')
        // The help of the address is its own: it no longer begins with the name of the field.
        ->toContain('Only needed when the console reaches the provider')
        ->not->toContain('Browser-facing provider URL. Only needed');
});

it('names each field of the advanced block of the single sign-on tab after itself, in Persian', function () {
    $page = seventhReadingSettings('sso', 'fa');
    app()->setLocale('en');

    expect($page)->toContain('<h3 class="form-label mb-2">پیشرفته</h3>')
        ->toContain('<label class="form-label" for="oidcScopes">محدوده‌های درخواستی از فراهم‌کننده</label>')
        ->toContain('<label class="form-label" for="oidcButtonLabel">متن دکمه‌ی ورود در صفحه‌ی ورود</label>')
        ->toContain('<label class="form-label" for="oidcPublicBaseUrl">نشانی فراهم‌کننده از دید مرورگر</label>')
        ->toContain('فقط وقتی لازم است که کنسول از نشانی دیگری به فراهم‌کننده برسد');
});

// --- The notifications tab ----------------------------------------------------

it('keeps the name of the button of a presence maintenance window on one line', function () {
    $page = seventhReadingSettings('notifications', 'fa');
    app()->setLocale('en');

    expect($page)->toContain('<form wire:submit="createPresenceSnooze" class="rd-fitrow">')
        ->toContain('<button class="btn btn-outline-warning" type="submit"')
        ->not->toContain('btn btn-outline-warning w-100');

    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.rd-fitrow \{[^}]*flex-wrap: wrap;/s')
        ->toMatch('/\.rd-fitrow > \.btn \{[^}]*flex: 0 0 auto;[^}]*white-space: nowrap;/s');
});

// --- The security tab ---------------------------------------------------------

it('gives the list of the API tokens the whole width of the page', function () {
    $page = seventhReadingSettings('security');
    app()->setLocale('en');

    // Outside the column that holds the form of the two factors above it (a column of the
    // whole width since the eighth reading; before that one of seven twelfths).
    // (A nested component is a placeholder here; the marks of the blocks of the template may
    // stand between the lines.)
    $column = '<div class="col-12">';
    $name = 'wire:name="App\Livewire\ApiTokenManager"';
    $list = strpos($page, $name);
    // The last column of the whole width that opens before the list is the one of the list.
    $at = $list === false ? false : strrpos(substr($page, 0, $list), $column);
    $between = $at === false ? '' : substr($page, $at + strlen($column), $list - $at - strlen($column));

    expect($list)->not->toBeFalse()
        ->and(trim((string) preg_replace('/>\s+</', '><', (string) preg_replace('/<!--.*?-->/', '', $between))))->toMatch('/^<div wire:id="[A-Za-z0-9]+"$/');
});

it('keeps the start of a token, the name of its creator and its date each on one line', function () {
    SystemRoles::ensure();
    $admin = seventhReadingAdmin();
    // The start of a token as the page shows it (twelve characters). It stands for no token.
    $prefix = 'cdk_reading1';
    ApiToken::create([
        'name' => 'Monitoring integration', 'token_hash' => hash('sha256', $prefix),
        'token_prefix' => $prefix, 'user_id' => $admin->getKey(),
        'permissions' => ['device' => 'r'], 'is_active' => true,
        'expires_at' => now()->addYear(),
    ]);
    app()->setLocale('en');

    $html = Livewire::actingAs($admin)->test(ApiTokenManager::class)->html();

    // The date is one value too: its cell keeps one line.
    expect($html)->toContain('<span class="rd-cell-sub rd-mono rd-one-line" title="'.$prefix.'…">'.$prefix.'…</span>')
        ->toContain('<td class="rd-nowrap text-nowrap" title="'.$admin->username.'">'.$admin->username.'</td>')
        ->toContain('<td class="rd-nowrap text-nowrap">');

    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.table \.rd-cell-sub\.rd-one-line \{[^}]*text-overflow: ellipsis;[^}]*white-space: nowrap;/s');
});

// --- The backups tab ----------------------------------------------------------

it('draws the file control of a restore from a file in the language of the page', function () {
    foreach (['en' => 'Choose file', 'fa' => 'انتخاب فایل'] as $locale => $label) {
        app()->setLocale($locale);
        $html = Livewire::actingAs(seventhReadingAdmin($locale))->test(BackupManager::class)->html();

        expect($html)->toContain('<div class="rd-filepick ')
            ->toContain('id="bk-restore-file" class="visually-hidden" tabindex="-1" wire:model="upload" accept=".tar"')
            ->toContain('<i class="ri-folder-open-line me-1" aria-hidden="true"></i>'.$label)
            ->not->toContain('<input type="file" class="form-control');
    }

    app()->setLocale('en');
});

// --- Dialogs ------------------------------------------------------------------

it('leaves the same room under the note of a group as under its name', function () {
    foreach (['devices', 'users'] as $type) {
        app()->setLocale('en');
        $html = Livewire::actingAs(seventhReadingAdmin())->test(GroupList::class)->call('create', $type)->html();

        expect($html)->toMatch('/<div class="mb-3">\s*<label class="form-label" for="gl-note">/');
    }
});

it('sets the code of the two-factor setup on the padding of the card', function () {
    app()->setLocale('en');
    $html = Livewire::actingAs(seventhReadingAdmin())->test(TwoFactorSettings::class)->call('startSetup')->html();

    expect($html)->toContain('<div class="col-md-5 mb-3">')
        ->not->toContain('col-md-5 text-center');
});

it('shows the ID of the device that is edited as a value that can be read, and takes one while a device is added', function () {
    SystemRoles::ensure();
    $admin = seventhReadingAdmin();
    $device = Device::create(['rustdesk_id' => '185473209', 'uuid' => 'u185473209', 'hostname' => 'TABLET-WH-02']);

    $page = Livewire::actingAs($admin)->test(DeviceList::class)->call('edit', $device->id);
    preg_match('/<input[^>]*id="dl-rustdesk-id"[^>]*>/', $page->html(), $edited);

    // Read-only and not switched off: as a field that is switched off it was drawn like a
    // placeholder, and it is the one line of the dialog that says which device it is.
    expect($edited)->toHaveCount(1)
        ->and($edited[0])->toContain('readonly')->not->toContain('disabled');

    $page->call('closeModal')->call('create');
    preg_match('/<input[^>]*id="dl-rustdesk-id"[^>]*>/', $page->html(), $added);

    expect($added)->toHaveCount(1)
        ->and($added[0])->not->toContain('readonly')->not->toContain('disabled');
});

// --- The shell and the lists --------------------------------------------------

it('rests the side menu on the edge of an entry, never through the middle of one', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/\.rd-sidebar-scroll \{[^}]*scroll-snap-type: y proximity;/s')
        ->toMatch('/\.rd-sidebar-scroll > \.rd-nav > li \{[^}]*scroll-snap-align: start;/s')
        // The shade at the top of a menu that is scrolled ends above the label of a whole entry.
        ->toMatch('/\.rd-sidebar-scroll\.rd-past-start::before \{[^}]*height: 0\.625rem;[^}]*margin-bottom: -0\.625rem;/s');

    $shell = File::get(public_path('assets/js/shell.js'));

    expect($shell)->toContain('function fitMenuEnd(scroller)')
        ->toContain('function menuEdgeBelow(scroller, place)');
});

it('lets the list of the devices fit its box on a laptop screen', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/@container \(width < 1160px\) \{.*?\.table:has\(td\.rd-selcol\) > :not\(caption\) > \* > \* \{\s*padding-inline: 0\.375rem;/s');
});
