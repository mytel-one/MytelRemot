<?php

use App\Models\DeviceGroup;
use App\Models\User;
use App\Support\ErrorPage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\HttpException;

// --- the trail and the sidebar ------------------------------------------------

it('writes the section of the trail as a name and names it as the sidebar does', function () {
    $page = $this->actingAs(User::factory()->admin()->create())->get('/users')->assertOk()->getContent();

    expect(preg_match('/<ol class="breadcrumb m-0">(.*?)<\/ol>/s', $page, $crumbs))->toBe(1)
        ->and($crumbs[1])->toContain('<li class="breadcrumb-item">'.__('mytel.nav_section').'</li>')
        ->and($crumbs[1])->not->toContain('javascript:void(0)')
        ->and($page)->toContain('<li class="rd-nav-title">'.__('mytel.nav_section').'</li>');
});

it('gives the pages of the organization the name of their section in the trail', function () {
    $this->actingAs(User::factory()->admin()->create());

    foreach (['/groups', '/roles', '/strategies', '/organizations', '/customers', '/support-cases', '/teams', '/departments', '/webhooks'] as $path) {
        $page = $this->get($path)->assertOk()->getContent();

        expect(preg_match('/<ol class="breadcrumb m-0">(.*?)<\/ol>/s', $page, $crumbs))->toBe(1)
            ->and($crumbs[1])->toContain('<li class="breadcrumb-item">'.__('mytel.nav_section').'</li>');
    }
});

it('keeps the entry of the users current on the page of one user', function () {
    $admin = User::factory()->admin()->create();
    $page = $this->actingAs($admin)->get(route('users.show', $admin->id))->assertOk()->getContent();

    expect(preg_match('/<li class="rd-nav-item rd-current">\s*<a href="[^"]*\/users" class="rd-nav-link active">/', $page))->toBe(1);
});

it('gives the strategies a mark of their own in the sidebar', function () {
    $page = $this->actingAs(User::factory()->admin()->create())->get('/roles')->assertOk()->getContent();

    expect(preg_match('/<i class="ri-shield-user-line"><\/i>\s*<span> '.__('common.roles').' <\/span>/', $page))->toBe(1)
        ->and(preg_match('/<i class="ri-equalizer-line"><\/i>\s*<span> '.__('common.strategies').' <\/span>/', $page))->toBe(1);
});

it('gives a tab with nothing in it no count', function () {
    $admin = User::factory()->admin()->create();
    $empty = $this->actingAs($admin)->get('/groups')->assertOk()->getContent();

    expect(substr_count($empty, 'bg-secondary-subtle text-secondary ms-1'))->toBe(0);

    DeviceGroup::create(['name' => 'Office', 'note' => 'Head office machines']);
    $one = $this->actingAs($admin)->get('/groups')->assertOk()->getContent();

    expect(substr_count($one, 'bg-secondary-subtle text-secondary ms-1'))->toBe(1);
});

// --- the menu of languages ------------------------------------------------------

it('lists the language of the page first in the menu of languages, with its mark', function () {
    $rows = function (string $html): array {
        expect(preg_match('/<form method="POST" action="[^"]*\/locale">(.*?)<\/form>/s', $html, $form))->toBe(1);
        expect(preg_match_all('/<button type="submit" name="locale" value="([^"]+)" class="dropdown-item ?([^"]*)"[^>]*>(.*?)<\/button>/s', $form[1], $rows, PREG_SET_ORDER))->toBe(count(User::LOCALES));

        return $rows;
    };

    $english = $rows($this->get('/login')->assertOk()->getContent());

    expect($english[0][1])->toBe('en')
        ->and($english[0][2])->toContain('active')
        ->and($english[0][3])->toContain('ri-check-line')
        ->and(array_column($english, 1))->toBe(array_values(array_unique(array_column($english, 1))))
        ->and(array_column($english, 1))->toContain('fa');

    foreach ($english as $row) {
        expect(trim(preg_replace('/\s+/', ' ', strip_tags($row[3]))))->toContain(User::LOCALES[$row[1]]);
    }

    $persian = $rows($this->get('/login', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertOk()->getContent());

    expect($persian[0][1])->toBe('fa')
        ->and($persian[0][2])->toContain('active')
        ->and($persian[0][3])->toContain(User::LOCALES['fa'])
        ->and($persian[1][1])->toBe('en');
});

// --- the pages of an error ------------------------------------------------------

it('says on the page of a dead invitation that the invitation is no longer valid', function () {
    $this->get(route('invite.show', 'inv_nonsense'))->assertNotFound()
        ->assertSee('mytel-error-code', false)
        ->assertSee(__('messages.invite_invalid'), false)
        ->assertDontSee(__('errors.text_404'), false);

    $persian = $this->get(route('invite.show', 'inv_nonsense'), ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertNotFound();
    app()->setLocale('fa');

    expect($persian->getContent())->toContain('dir="rtl"')
        ->toContain(__('messages.invite_invalid'))
        ->not->toContain(__('errors.text_404'));
});

it('keeps the line of its status on the page of an address that leads nowhere', function () {
    $this->get('/no-such-page')->assertNotFound()
        ->assertSee('mytel-error-code', false)
        ->assertSee(__('errors.text_404'), false)
        ->assertDontSee(__('messages.invite_invalid'), false);
});

it('keeps the line of its status on the page of a form without its token', function () {
    // A form without its token is sent back to the sign-in card before a page is
    // drawn (bootstrap/app.php); the page itself is read where it is made, with
    // the sentence the framework puts on that refusal.
    $page = ErrorPage::wrap(
        new Response('', 419),
        Request::create('/login', 'POST'),
        new HttpException(419, 'CSRF token mismatch.'),
    );

    expect($page->getStatusCode())->toBe(419)
        ->and($page->getContent())->toContain(__('errors.text_419'))
        ->not->toContain('CSRF token mismatch.');
});

// --- lists and cells -------------------------------------------------------------

it('draws the export of the device list as a button, as the log screens do', function () {
    $page = $this->actingAs(User::factory()->admin()->create())->get('/devices')->assertOk()->getContent();

    expect($page)->toContain('<button type="button" class="btn btn-sm btn-outline-light" wire:click="exportCsv"');
});

it('gives the field of a Jalali date the corners of the page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/logs/connections', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertOk()
        ->assertSee('form-control rd-jalali-date text-start', false);

    $this->actingAs($admin)->get('/logs/connections')->assertOk()
        ->assertDontSee('rd-jalali-date', false);
});

// --- the words --------------------------------------------------------------------

it('keeps the Latin mark of the second step out of a Persian page', function () {
    app()->setLocale('fa');

    expect(__('common.2fa'))->toBe('دومرحله‌ای')
        ->and(__('mytel.nav_section'))->not->toBe(__('mytel.organizations'))
        ->and(__('mytel_ui.nav_quick_connect_placeholder'))->toBe('شناسه‌ی دستگاه');

    app()->setLocale('en');

    expect(__('roles.new_role'))->toBe('Add role');
});

// --- what a browser reads: the sheets and the script --------------------------------

it('keeps the room for the line under the active tab, the mark of a menu that goes on and the corners of a left-to-right field', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));
    $overlay = File::get(public_path('assets/css/mytel-rtl.css'));
    $shell = File::get(public_path('assets/js/shell.js'));

    expect($theme)->toContain(':root .rd-tabbar {')
        ->toContain('.rd-sidebar-scroll > .rd-scrollcue {')
        ->toContain('.rd-scrollcue-mark {')
        ->toContain('.rd-stat-foot > .rd-dot {')
        ->toContain('max-width: 15rem;')
        ->not->toContain('-webkit-mask-image: linear-gradient(to bottom')
        ->and($overlay)->toContain('.input-group > .form-control.rd-jalali-date:last-child {')
        ->and(strpos($overlay, '.input-group > .form-control.rd-jalali-date:last-child {'))
        ->toBeGreaterThan(strpos($overlay, '.btn:last-of-type) {'))
        ->and($shell)->toContain("'.modal-body, .rd-scrollbox, .rd-sidebar-scroll'")
        ->toContain("sheet.classList.add('rd-scrollcue-mark')");

    expect(File::get(resource_path('views/livewire/partials/device-flow-node.blade.php')))->toContain('size="fs-24"')
        ->not->toContain('fs-20');
});
