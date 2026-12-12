<?php

use App\Livewire\AddressBookManager;
use App\Livewire\ApiTokenManager;
use App\Livewire\ClientDownloadManager;
use App\Livewire\DeviceDetail;
use App\Models\AddressBook;
use App\Models\ApiToken;
use App\Models\Device;
use App\Models\Role;
use App\Models\User;
use App\MyTel\Tenancy\SystemRoles;
use App\Support\Permissions;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/*
 * The third reading: a word of English on a Persian page that is not the
 * customer's own data. The names the product itself gives a thing — a book
 * nobody has named, a role it shipped, an area a token can reach — are read
 * from the catalogs of the page, on every page that prints them.
 */

function thirdPersian(): string
{
    return 'fa-IR,fa;q=0.9';
}

// --- the address books ---------------------------------------------------------

it('reads the name of a personal book nobody has named from the catalog, and leaves every other name as written', function () {
    $owner = User::factory()->create();
    $unnamed = AddressBook::personalFor($owner);
    $padded = AddressBook::create(['name' => '  my ADDRESS book ', 'owner_user_id' => $owner->id, 'is_personal' => true]);
    $renamed = AddressBook::create(['name' => 'Lab machines', 'owner_user_id' => $owner->id, 'is_personal' => true]);
    $shared = AddressBook::create(['name' => 'My address book', 'owner_user_id' => $owner->id, 'is_personal' => false]);

    app()->setLocale('fa');
    expect($unnamed->displayName())->toBe(__('address_books.my_address_book'))
        ->and($padded->displayName())->toBe(__('address_books.my_address_book'))
        ->and($renamed->displayName())->toBe('Lab machines')
        ->and($shared->displayName())->toBe('My address book')
        ->and($unnamed->name)->toBe('My address book');

    app()->setLocale('en');
    expect($unnamed->displayName())->toBe('My address book');
});

it('names an unnamed personal book and an owner who is gone on the page of the address books', function () {
    $admin = User::factory()->admin()->create(['locale' => 'fa']);
    AddressBook::personalFor($admin);
    $orphan = AddressBook::create(['name' => 'My address book', 'owner_user_id' => 999999, 'is_personal' => true]);

    $page = $this->actingAs($admin)
        ->get(route('address-books').'?selectedBookId='.$orphan->id, ['Accept-Language' => thirdPersian()])
        ->assertOk()->getContent();

    app()->setLocale('fa');
    $heading = preg_quote(__('address_books.my_address_book'), '/');
    $unknown = preg_quote(__('common.unknown'), '/');

    expect(preg_match('/<h2 class="header-title d-flex align-items-center gap-2 flex-wrap">\s*(?:<!--.*?-->\s*)*'.$heading.'\s*(?:<!--.*?-->\s*)*<span class="badge bg-warning-subtle text-warning">'.preg_quote(__('address_books.orphaned'), '/').'<\/span>/', $page))->toBe(1)
        ->and(preg_match('/<i class="ri-user-line me-1" aria-hidden="true"><\/i><bdi>'.$unknown.'<\/bdi>/', $page))->toBe(1)
        ->and($page)->toContain('ri-user-line me-1"></i><bdi>'.__('common.unknown').'</bdi>')
        ->and($page)->not->toContain('>unknown<')
        ->and($page)->not->toContain('>My address book<');
});

it('names the unnamed personal book on the page of its owner, in the language of the page', function () {
    $owner = User::factory()->create();
    AddressBook::personalFor($owner);
    $admin = User::factory()->admin()->create();

    $english = $this->actingAs($admin)->get(route('users.show', $owner->id))->assertOk()->getContent();
    $persian = $this->actingAs($admin)->get(route('users.show', $owner->id), ['Accept-Language' => thirdPersian()])->assertOk()->getContent();

    app()->setLocale('fa');
    expect($english)->toContain('My address book')
        ->and($persian)->toContain(__('address_books.my_address_book'))
        ->and($persian)->not->toContain('My address book');
});

it('names the unnamed personal book in the list of the books a device is added to', function () {
    $admin = User::factory()->admin()->create(['locale' => 'fa']);
    $book = AddressBook::personalFor($admin);
    $device = Device::create(['rustdesk_id' => '813000001', 'uuid' => 'td1', 'hostname' => 'TILDE-PC', 'user_id' => $admin->id]);

    app()->setLocale('fa');
    $picker = Livewire::actingAs($admin)
        ->test(DeviceDetail::class, ['deviceId' => $device->id])
        ->call('openAbPicker')
        ->html();

    // Between the name and its kind stand the marks and the blanks of the template.
    $option = '<option value="'.$book->id.'">\s*(?:<!--.*?-->\s*)*'.preg_quote(__('address_books.my_address_book'), '/').'\s*(?:<!--.*?-->\s*)*\('.preg_quote(__('users.book_kind_personal'), '/').'\)\s*(?:<!--.*?-->\s*)*<\/option>';

    expect(preg_match('/'.$option.'/s', $picker))->toBe(1);
});

// --- the device ----------------------------------------------------------------

it('keeps what the client reported about a device in one piece on a right-to-left page', function () {
    $device = Device::create(['rustdesk_id' => '813000002', 'uuid' => 'td2', 'hostname' => 'TILDE-PC', 'cpu' => '4 vCPU, 2.4 GHz', 'memory' => '16 GB', 'version' => '1.4.2']);

    $page = $this->actingAs(User::factory()->admin()->create(['locale' => 'fa']))
        ->get('/devices/'.$device->id, ['Accept-Language' => thirdPersian()])
        ->assertOk()->getContent();

    // Each in an island of its own, so the number at its start is not drawn at its end.
    foreach (['4 vCPU, 2.4 GHz', '16 GB', '1.4.2'] as $text) {
        expect($page)->toContain('<bdi>'.$text.'</bdi>');
    }
});

// --- what the second reading of the screenshots found -------------------------

it('keeps the pieces of a phone card on their own, so a number after Latin letters stays with its words', function () {
    $admin = User::factory()->admin()->create(['locale' => 'fa']);
    Device::create(['rustdesk_id' => '813000003', 'uuid' => 'td3', 'hostname' => 'LOBBY-KIOSK', 'username' => 'kiosk', 'version' => '1.4.1', 'last_online_at' => now()->subHours(15)]);

    $page = $this->actingAs($admin)->get('/devices', ['Accept-Language' => thirdPersian()])->assertOk()->getContent();

    // The marks Livewire leaves around a block of its own are not page text.
    $page = (string) preg_replace('/<!--.*?-->|<!\[if BLOCK]>|<!\[endif]>/s', '', $page);

    expect(preg_match('/<bdi>kiosk<\/bdi>\s*·\s*<bdi class="mytel-id">v1\.4\.1<\/bdi>/', $page))->toBe(1)
        ->and(preg_match('/·\s*<bdi class="text-nowrap">۱۵ ساعت پیش<\/bdi>/', $page))->toBe(1);
});

it('has every signed-out form checked by the server, never by the bubble of the browser', function (string $view) {
    expect(File::get(resource_path('views/auth/'.$view.'.blade.php')))->toContain(' novalidate>');
})->with(['login', 'password-request', 'password-reset', 'two-factor-challenge', 'email-challenge', 'invite']);

it('says why there is no reset link once, not in a banner and again in a line', function () {
    $this->get('/login')->assertOk()->assertSee(__('auth.reset_not_available_here'));

    $this->withSession(['notice' => __('auth.reset_not_available_here')])->get('/login')->assertOk()
        ->assertSee(__('auth.reset_not_available_here'), false)
        ->assertDontSee('rd-auth-quiet-reset');
});

it('sets the palette of a tag beside the colour field it changes', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(AddressBookManager::class)
        ->call('openAddTag')
        ->assertSee('<div class="rd-color-row">', false)
        ->assertSee('<div class="col-12">
                                    <label class="form-label" for="ab-tag-name">', false);
});

it('keeps the identifier and the platform of an entry on one line, and the moment of a row', function () {
    $admin = User::factory()->admin()->create();
    AddressBook::create(['name' => 'Lab', 'owner_user_id' => $admin->id, 'is_personal' => false])
        ->entries()->create(['rustdesk_id' => '813000004', 'platform' => 'Windows']);

    $page = Livewire::actingAs($admin)->test(AddressBookManager::class)->html();

    expect($page)->toContain('<span class="rd-cell-sub text-nowrap">')
        ->and($page)->toContain('<td class="text-nowrap"><span title="');
});

it('names the field of a version as a number of the page and the mark of a platform as the tiles draw it', function () {
    $build = Livewire::actingAs(User::factory()->admin()->create())
        ->test(ClientDownloadManager::class)
        ->call('create')
        ->html();

    expect($build)->toContain('id="cd-version" class="form-control rd-version')
        ->and(File::get(public_path('assets/css/mytel-rtl.css')))->toContain(':where([dir="rtl"]) .rd-version {
    direction: ltr;
    text-align: end;
}')
        ->and(File::get(public_path('assets/css/mytel.css')))->toContain('@media (min-width: 576px) and (max-height: 800px) {
    .modal {
        --bs-modal-margin: 0.75rem;
    }
}')
        ->and(File::get(public_path('assets/css/mytel.css')))->toContain('@media (min-width: 992px) and (max-height: 820px) {
    .mytel-auth-stage {
        padding-block: 4.5rem 0.5rem;
    }
}');

    $page = File::get(resource_path('views/downloads/index.blade.php'));

    expect($page)->toContain('<p class="rd-dl-group">')
        ->and($page)->toContain('size="fs-24" class="rd-dl-icon"')
        ->and($page)->not->toContain('size="fs-20" class="me-1"');
});

it('holds the words of two Persian lines of the downloads page together', function () {
    $nbsp = "\u{00A0}";

    expect(__('downloads.installers_for_this_server_pre', locale: 'fa'))->toContain('تنظیم'.$nbsp.'شده‌اند')
        ->and(__('downloads.administrator_uploads_them_under_system', locale: 'fa'))->toContain('سیستم'.$nbsp.'←'.$nbsp.'دانلودهای کلاینت');
});

// --- the roles -----------------------------------------------------------------

it('reads the name of a system role from the catalog in the top bar and the drawer of the sidebar', function () {
    SystemRoles::ensure();
    $manager = User::factory()->create(['locale' => 'fa', 'role_id' => Role::where('name', SystemRoles::SUPPORT_MANAGER)->value('id')]);

    $page = $this->actingAs($manager)->get('/users', ['Accept-Language' => thirdPersian()])->assertOk()->getContent();

    app()->setLocale('fa');
    expect($page)->toContain('<h6 class="rd-topbar-role">'.__('roles.system_support_manager').'</h6>')
        ->and($page)->toContain('<span class="mytel-drawer-role">'.__('roles.system_support_manager').'</span>')
        ->and($page)->not->toContain('>'.SystemRoles::SUPPORT_MANAGER.'<');
});

it('has no page that prints the name of a role as it is stored', function () {
    $raw = [];
    foreach (File::allFiles(resource_path('views')) as $file) {
        if (preg_match('/->role\?->name\b|->role->name\b/', $file->getContents())) {
            $raw[] = $file->getRelativePathname();
        }
    }

    expect($raw)->toBe([]);
});

// --- the tokens ----------------------------------------------------------------

it('names every resource a token can reach from the catalog, in the dialog and in the list', function (string $locale) {
    app()->setLocale($locale);
    $labels = Permissions::resourceLabels();

    expect(collect($labels)->keys()->sort()->values()->all())->toBe(collect(ApiToken::RESOURCES)->sort()->values()->all());

    $component = Livewire::actingAs(User::factory()->admin()->create())->test(ApiTokenManager::class)->call('create');
    $dialog = $component->html();

    foreach (ApiToken::RESOURCES as $res) {
        expect($dialog)->toContain('<td>'.$labels[$res].'</td>')
            ->and($dialog)->toContain('<label class="form-label mb-1" for="at-perm-'.$res.'">'.$labels[$res].'</label>');
    }

    $list = $component->set('name', 'Rollout')
        ->set('permissions.device', 'rw')
        ->set('permissions.webhook', 'r')
        ->call('save')
        ->assertHasNoErrors()
        ->html();

    expect($list)->toContain($labels['device'].': '.__('api_tokens.read_write'))
        ->and($list)->toContain($labels['webhook'].': '.__('api_tokens.read'))
        ->and($list)->not->toContain(': RW')
        ->and($list)->not->toContain(': R<');
})->with(['en', 'fa']);
