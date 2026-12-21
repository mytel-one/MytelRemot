<?php

use App\Livewire\AddressBookManager;
use App\Livewire\ClientDownloadManager;
use App\Livewire\DeviceList;
use App\Livewire\SettingsPage;
use App\Livewire\TwoFactorSettings;
use App\Models\AddressBook;
use App\Models\AddressBookEntry;
use App\Models\ClientDownload;
use App\Models\Setting;
use App\Models\User;
use App\Support\Locale;
use App\Support\ProductName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * The parts of the design audit of 2026-12-12 that are settled in the markup of a
 * component: the picker over the file control of the build dialog, the key of the
 * second step, the two decisions of the pending list, the palette of a new tag, and
 * what a copy button is called and says. What these look like belongs to the
 * stylesheets and is not checked here.
 */

function pickerAdmin(string $locale = 'en'): User
{
    app()->setLocale($locale);

    return User::factory()->admin()->create(['locale' => $locale]);
}

/** A stored build; the disk is a fake, so nothing is written anywhere real. */
function pickerDownload(array $overrides = []): ClientDownload
{
    Storage::fake(ClientDownload::DISK);
    Storage::disk(ClientDownload::DISK)->put('stored-picker.exe', 'binary-bytes');

    return ClientDownload::create(array_merge([
        'label' => 'Support client',
        'platform' => 'windows',
        'arch' => 'x86_64',
        'filename' => 'stored-picker.exe',
        'original_name' => 'mytel-remote-setup.exe',
        'size' => 12,
        'is_published' => true,
        'sort_order' => 0,
    ], $overrides));
}

// --- Client downloads: the build dialog -------------------------------------

it('puts a picker of the theme over the file control, in the language of the page', function () {
    // G2-3, G2-19. The control of the browser is in the language of the browser and
    // wears its paint; the product does not control either.
    foreach (['en' => ['Choose file', 'No file chosen'], 'fa' => ['انتخاب فایل', 'فایلی انتخاب نشده است']] as $locale => [$button, $empty]) {
        $html = Livewire::actingAs(pickerAdmin($locale))->test(ClientDownloadManager::class)->call('create')->html();

        expect($html)->toContain('<div class="rd-filepick ')
            ->and($html)->toContain('<button type="button" class="btn btn-sm btn-light" data-cd-pick>')
            ->and($html)->toContain($button)
            ->and($html)->toContain('data-cd-name')
            ->and($html)->toContain('data-empty="'.$empty.'" aria-live="polite">'.$empty.'</span>')
            // The control itself stays, and is still the one Livewire listens to.
            ->and($html)->toContain('<input type="file" id="cd-file" class="visually-hidden" tabindex="-1" wire:model="file">')
            ->and($html)->toContain('<div class="rd-filepick-row" wire:ignore>');
    }
});

it('opens the build dialog wide, so its help is not cut mid-sentence', function () {
    // G2-4.
    $html = Livewire::actingAs(pickerAdmin())->test(ClientDownloadManager::class)->call('create')->html();

    expect($html)->toContain('modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable');
});

it('names the file already stored when a build is edited, and the one just picked', function () {
    $download = pickerDownload();
    $component = Livewire::actingAs(pickerAdmin())->test(ClientDownloadManager::class);

    expect($component->call('edit', $download->id)->html())
        ->toContain('aria-live="polite">mytel-remote-setup.exe</span>');

    // A file in flight is known to the page at once, in the name of the control.
    $picked = UploadedFile::fake()->create('mytel-remote-setup-1.4.0.exe', 8);

    expect($component->call('closeModal')->call('create')->set('file', $picked)->html())
        ->toContain('aria-live="polite">mytel-remote-setup-1.4.0.exe</span>');
});

it('writes the count of downloads with its unit, and one as one', function () {
    // D-10. A Persian zero on its own is a dot: it read as a control that is on.
    pickerDownload(['download_count' => 0]);
    $once = pickerDownload(['filename' => 'stored-picker-1.exe', 'original_name' => 'second.exe']);
    $once->forceFill(['download_count' => 1])->save();

    $html = Livewire::actingAs(pickerAdmin())->test(ClientDownloadManager::class)->html();

    expect($html)->toContain('0 downloads')
        ->and($html)->toContain('1 download')
        ->not->toContain('1 downloads');

    app()->setLocale('fa');
    $html = Livewire::actingAs(pickerAdmin('fa'))->test(ClientDownloadManager::class)->html();

    expect($html)->toContain('۰ دانلود');
});

it('says which product reads the platform off a file, not a placeholder', function () {
    // The sentence of the empty list takes the product's name; it was asked for
    // none and showed its own placeholder.
    $html = Livewire::actingAs(pickerAdmin())->test(ClientDownloadManager::class)->html();

    expect($html)->not->toContain(':product')
        ->and($html)->toContain(ProductName::for())
        ->and($html)->toContain('<td colspan="7" class="rd-empty-cell">');
});

it('reads the platform mark in the label cell, and keeps a short value on one line', function () {
    // D-9. A column of its own for a 20-pixel mark cost more room than the label
    // had, and the label broke in two; a size broke into its number and its unit.
    pickerDownload();

    $html = Livewire::actingAs(pickerAdmin())->test(ClientDownloadManager::class)->html();

    expect($html)->toContain('<th>'.__('downloads.label').'</th>')
        ->and($html)->toContain('<th class="rd-col-compact">'.__('common.size').'</th>')
        ->and($html)->toContain('<td class="rd-col-compact">')
        ->and($html)->toContain('<span class="fw-semibold text-truncate" title="Support client">Support client</span>')
        // D-11. The first header of the list was "OS" on a page with seven Persian ones.
        ->and(app()->setLocale('fa'))->toBeNull();

    expect(__('common.os'))->toBe('سیستم‌عامل');
});

it('lets a build be moved from a phone, with the same actions as the table', function () {
    // M4-23. The order of the builds could be changed from the table only.
    pickerDownload();

    $html = Livewire::actingAs(pickerAdmin())->test(ClientDownloadManager::class)->html();

    // Up and down, once in the table and once in the list of cards.
    expect(substr_count($html, 'wire:click="move('))->toBe(4)
        ->and(substr_count($html, 'title="'.__('downloads.move_up').'"'))->toBe(2)
        ->and(substr_count($html, 'title="'.__('downloads.move_down').'"'))->toBe(2);
});

it('sets each island of the card line on its own, and keeps a version as data', function () {
    // M4-2, M5-3. Size, version and count set as one string were torn apart in
    // right-to-left: the unit jumped to the far end and the count joined the size.
    pickerDownload(['version' => '1.4.0']);

    foreach (['en', 'fa'] as $locale) {
        $html = Livewire::actingAs(pickerAdmin($locale))->test(ClientDownloadManager::class)->html();
        $download = ClientDownload::sole();

        expect($html)->toContain('<span class="rd-mini-sub">')
            ->and($html)->toContain(Locale::identifier($download->humanSize())->toHtml())
            ->and($html)->toContain(Locale::identifier('1.4.0')->toHtml());
    }

    // M4-19. The file name shows "1.4.0" in Latin digits; the line under it
    // used to show the same version in Persian ones.
    app()->setLocale('fa');
    expect(Livewire::actingAs(pickerAdmin('fa'))->test(ClientDownloadManager::class)->html())
        ->toContain('<bdi class="mytel-id">1.4.0</bdi>');
});

// --- Devices: the pending list ----------------------------------------------

it('keeps the two decisions of the pending list apart, as a pair of buttons', function () {
    // G1-23. Two text links, 22 pixels between their glyphs, read as one cluster.
    Setting::put('require_device_approval', '1');
    $this->postJson('/api/sysinfo', [
        'id' => '300000777', 'uuid' => 'u-picker', 'hostname' => 'PC-777',
        'os' => 'windows / Windows 11', 'username' => 'winuser', 'version' => '1.4.2',
    ])->assertOk();

    $html = Livewire::actingAs(pickerAdmin())->test(DeviceList::class)->call('openPending')->html();

    expect($html)->toContain('<span class="rd-decide">')
        ->and($html)->toContain('<div class="rd-mini-acts rd-decide">')
        ->and($html)->toContain('class="btn btn-sm btn-success" wire:click="approveDevice(')
        // Once in the table and once in the list of cards.
        ->and(substr_count($html, 'class="btn btn-sm btn-outline-danger"'))->toBe(2);
});

// --- Address books -----------------------------------------------------------

it('starts a new tag on a colour of the product and offers the rest as swatches', function () {
    // G2-12. The first tag opened on a blue that belongs to no product.
    foreach (AddressBookManager::TAG_COLORS as $colour) {
        expect($colour)->toMatch('/^#[0-9A-Fa-f]{6}$/');
    }

    expect(AddressBookManager::TAG_COLOR)->toBe(AddressBookManager::TAG_COLORS[0]);

    $component = Livewire::actingAs(pickerAdmin())->test(AddressBookManager::class);
    $html = $component->call('openAddTag')->html();

    expect($component->get('tagColor'))->toBe(AddressBookManager::TAG_COLOR)
        ->and(substr_count($html, 'class="rd-swatch"'))->toBe(count(AddressBookManager::TAG_COLORS))
        ->and(substr_count($html, 'aria-pressed="true"'))->toBe(1)
        ->and(substr_count($html, 'aria-pressed="false"'))->toBe(count(AddressBookManager::TAG_COLORS) - 1);
});

it('gives the note of a book a line of its own, apart from its owner', function () {
    // M2-5. A Latin owner and a Latin note set as one run inside a right-to-left
    // line read as one left-to-right sentence, the owner as its first word.
    $owner = pickerAdmin();
    AddressBook::create([
        'name' => 'Support queue', 'owner_user_id' => $owner->id, 'is_personal' => false,
        'note' => 'Demo address book shared with the support team.',
    ]);

    $html = Livewire::actingAs($owner)->test(AddressBookManager::class)->html();

    expect($html)->toContain('<bdi>'.$owner->username.'</bdi>')
        ->and($html)->toContain('<span class="d-block mt-1" dir="auto">Demo address book shared with the support team.</span>');
});

it('puts the relative time of an entry with its identifier, and a row of tags only when there is one', function () {
    // M2-17. The last row of every entry card held the relative time alone.
    $owner = pickerAdmin();
    $book = AddressBook::create(['name' => 'Support queue', 'owner_user_id' => $owner->id, 'is_personal' => false]);
    $entry = AddressBookEntry::create(['address_book_id' => $book->id, 'rustdesk_id' => '467291835', 'alias' => 'Sales laptop']);

    $html = Livewire::actingAs($owner)->test(AddressBookManager::class)->call('selectBook', $book->id)->html();

    expect($html)->toContain('<span class="rd-mini-sub" title="'.Locale::title($entry->created_at).'">')
        ->and($html)->toContain('<bdi class="text-nowrap">Sales laptop</bdi>')
        ->and($html)->not->toContain('text-muted ms-auto');
});

// --- Account: the second step ------------------------------------------------

it('shows the key of the second step as a block that wraps, beside a copy button with a name', function () {
    // G2-6, G2-8. In a one-line field only the first forty characters were
    // visible, and the button beside it had no name and no room.
    $html = Livewire::actingAs(User::factory()->create())
        ->test(TwoFactorSettings::class)
        ->call('startSetup')
        ->html();

    $grouped = trim(chunk_split(session('2fa_setup_secret'), 4, ' '));

    expect($html)->toContain('<span class="rd-mono rd-secret-text" id="tf-secret" dir="ltr">'.$grouped.'</span>')
        ->and($html)->toContain('class="btn btn-sm btn-light rd-secret-copy" title="Copy" aria-label="Copy"')
        ->and($html)->not->toContain('input-group input-group-sm mb-3');
});

it('draws Cancel on the second step as the quiet filled button of every dialog', function () {
    // G2-13. It was the outlined one here and the filled one everywhere else.
    $html = Livewire::actingAs(User::factory()->create())
        ->test(TwoFactorSettings::class)
        ->call('startSetup')
        ->html();

    expect($html)->toContain('<button type="button" class="btn btn-light" wire:click="cancelSetup">'.__('common.cancel').'</button>')
        ->and($html)->not->toContain('btn-outline-light" wire:click="cancelSetup"');
});

it('leaves room for the six digits of the example code', function () {
    // The example lost its last digit at the border of a field a third of the card wide.
    $html = Livewire::actingAs(User::factory()->create())
        ->test(TwoFactorSettings::class)
        ->call('startSetup')
        ->html();

    expect($html)->toContain('<div class="col-12 col-sm-4">');
});

// --- Copy buttons ------------------------------------------------------------

it('tells a copy button what to say in the language of the page', function () {
    foreach (['en' => ['Copied', 'Press Ctrl+C to copy'], 'fa' => ['کپی شد', 'کپی نشد؛ با Ctrl+C کپی کنید']] as $locale => [$done, $failed]) {
        $this->actingAs(pickerAdmin($locale))->get('/devices')->assertOk()
            ->assertSee('data-rd-copied="'.$done.'"', false)
            ->assertSee('data-rd-copy-failed="'.$failed.'"', false);
    }
});

it('gives a copy button its own name back after it has spoken', function () {
    // G2-8. The helper took the name off the button when its message was gone, so
    // an icon-only button was left without one.
    $helper = file_get_contents(public_path('assets/js/cortendesk.js'));

    expect($helper)->toContain("saying('rdCopied', 'Copied')")
        ->and($helper)->toContain("saying('rdCopyFailed', 'Press Ctrl+C to copy')")
        ->and($helper)->toContain("button.setAttribute('aria-label', name)")
        ->and($helper)->toContain("button.setAttribute('title', tip)");
});

it('names the copy buttons beside the server values', function () {
    $html = Livewire::actingAs(pickerAdmin())->test(SettingsPage::class)->html();

    expect(substr_count($html, 'title="Copy" aria-label="Copy" onclick="rdCopyPrevious(this)"'))->toBe(4)
        ->and(substr_count($html, '<i class="ri-file-copy-line" aria-hidden="true"></i></button>'))->toBe(4);
});

// --- Headings ----------------------------------------------------------------

it('gives a page one heading of the first level, and no card the level it had', function () {
    // M2-13, M6-17. The page title was an h4, the level of every card under it, and
    // the page had no h1. A card and a dialog are sections of the page: h2.
    $page = $this->actingAs(pickerAdmin())->get('/devices')->assertOk()->getContent();

    expect(substr_count($page, '<h1 class="rd-page-title">'))->toBe(1)
        ->and($page)->not->toContain('<h4 class="rd-page-title">');

    foreach (File::allFiles(resource_path('views')) as $file) {
        $view = file_get_contents($file->getPathname());

        expect($view)->not->toContain('<h4 class="header-title"')
            ->and($view)->not->toContain('<h5 class="modal-title"')
            ->and($view)->not->toContain('<h5 id="delete-device-title" class="modal-title"')
            ->and($view)->not->toContain('<h5 id="move-group-title" class="modal-title"')
            ->and($view)->not->toContain('<h5 class="card-title')
            // Every heading is closed with the tag of its own level: the first sweep
            // of the levels changed the opening tag of each and left its closing one.
            ->and(substr_count($view, '<h2'))->toBe(substr_count($view, '</h2>'))
            ->and(substr_count($view, '<h4'))->toBe(substr_count($view, '</h4>'))
            ->and(substr_count($view, '<h5'))->toBe(substr_count($view, '</h5>'));
    }
});
