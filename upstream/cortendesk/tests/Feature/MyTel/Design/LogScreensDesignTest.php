<?php

use App\Livewire\AddressBookManager;
use App\Livewire\AlarmLogList;
use App\Livewire\ConnectionLog;
use App\Livewire\ConsoleAuditList;
use App\Livewire\FileTransferLog;
use App\Livewire\LoginLogList;
use App\Models\AddressBook;
use App\Models\AddressBookEntry;
use App\Models\AlarmLog;
use App\Models\AuditFileTransfer;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\LoginLog;
use App\Models\User;
use App\Support\Locale;
use Livewire\Livewire;

/*
 * How the log screens, the address books and the diagnostics page show what they
 * hold, after the design audit of 2026-12-12: a value that is code keeps its own
 * direction, a code is shown as a name, an empty value is not a dash over a
 * value, and a phone card says what only a hover said before. The identifiers of
 * the findings (C-n of the desktop review, M3-n of the review on a phone) stand
 * at the tests that cover them.
 */

/** Every kind of target the audit page knows, by every code the console and its demo data write. */
const LOG_DESIGN_TARGETS = [
    'address_book' => 'Address book', 'address-book' => 'Address book', 'api_token' => 'API token', 'backup' => 'Backup',
    'client_download' => 'Client download', 'connection' => 'Connection', 'customer' => 'Customer', 'department' => 'Department',
    'device' => 'Device', 'device_group' => 'Device group', 'device-group' => 'Device group', 'group' => 'Group',
    'invitation' => 'Invitation', 'logs' => 'Logs', 'organization' => 'Organization', 'role' => 'Role', 'setting' => 'Settings',
    'settings' => 'Settings', 'strategy' => 'Strategy', 'support_case' => 'Support case', 'team' => 'Team', 'user' => 'User',
    'webhook' => 'Webhook',
];

/** The same names in Persian. */
const LOG_DESIGN_TARGETS_FA = [
    'address_book' => 'دفترچه آدرس', 'address-book' => 'دفترچه آدرس', 'api_token' => 'توکن API', 'backup' => 'نسخه‌ی پشتیبان',
    'client_download' => 'دانلود کلاینت', 'connection' => 'اتصال', 'customer' => 'مشتری', 'department' => 'بخش',
    'device' => 'دستگاه', 'device_group' => 'گروه دستگاه', 'device-group' => 'گروه دستگاه', 'group' => 'گروه',
    'invitation' => 'دعوت‌نامه', 'logs' => 'گزارش‌ها', 'organization' => 'سازمان', 'role' => 'نقش', 'setting' => 'تنظیمات',
    'settings' => 'تنظیمات', 'strategy' => 'راهبرد', 'support_case' => 'مورد پشتیبانی', 'team' => 'تیم', 'user' => 'کاربر',
    'webhook' => 'وب‌هوک',
];

/** The four logs the audit reviewed. */
const LOG_DESIGN_LOGS = [FileTransferLog::class, AlarmLogList::class, ConsoleAuditList::class, LoginLogList::class];

/** An administrator signed in, and the component rendered in the language of the console. */
function logDesignHtml(string $component, string $locale = 'en', ?User $user = null): string
{
    app()->setLocale($locale);

    return logDesignMarkup(Livewire::actingAs($user ?? User::factory()->admin()->create())->test($component)->html());
}

/** The markup without the comments a Livewire component leaves in the page. */
function logDesignMarkup(string $html): string
{
    return preg_replace('/<!--.*?-->/s', '', $html) ?? $html;
}

/** What an HTML string says, as a reader meets it: no tags and no attributes, single spaces. */
function logDesignText(string $html): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
}

/** A shared book named "Support queue" with $entries entries, owned by $owner. */
function logDesignBook(User $owner, int $entries = 2): AddressBook
{
    $book = AddressBook::create(['name' => 'Support queue', 'owner_user_id' => $owner->id, 'is_personal' => false]);

    for ($n = 1; $n <= $entries; $n++) {
        AddressBookEntry::create(['address_book_id' => $book->id, 'rustdesk_id' => (string) (910000000 + $n)]);
    }

    return $book;
}

/** A file transfer of one file, sent from a named administrator. */
function logDesignTransfer(string $path = '/a'): AuditFileTransfer
{
    return AuditFileTransfer::create(['rustdesk_id' => '395806214', 'from_peer' => '291746503', 'from_name' => 'Demo Administrator', 'path' => $path, 'info' => '{}', 'direction' => 0]);
}

// --- File transfer log ------------------------------------------------------

it('keeps a transferred path in its own direction, in the table and on the card (C-4)', function () {
    $path = '/srv/shared/reports/quarterly-summary.pdf';
    logDesignTransfer($path);

    $span = '<span class="rd-mono text-break" dir="ltr" title="'.$path.'">'.$path.'</span>';

    foreach (['en', 'fa'] as $locale) {
        expect(substr_count(logDesignHtml(FileTransferLog::class, $locale), $span))->toBe(2);
    }
});

it('wraps the path of a phone card instead of cutting it, with the icon of its own (M3-2, M3-11)', function () {
    logDesignTransfer('/home/deploy/builds/console-1.4.2.tar.gz');

    $html = logDesignHtml(FileTransferLog::class);

    expect($html)->toContain('<div class="mt-2 d-flex align-items-start gap-2">')
        ->toContain('<i class="ri-file-line flex-shrink-0"></i>')
        ->not->toContain('text-truncate');
});

it('gives the line about who sent the files the whole width of the card (M3-21)', function (string $locale, string $line) {
    logDesignTransfer();

    $html = logDesignHtml(FileTransferLog::class, $locale);

    // Under the head, where the badge took its share of the line from the text beside it.
    expect($html)->toContain('<span class="rd-mini-sub">'.$line.'</span>')
        ->toMatch('/rd-mini-head align-items-center">\s*<span class="rd-mini-title">395806214<\/span>/');
})->with(['English' => ['en', 'from 291746503 (Demo Administrator)'], 'Persian' => ['fa', 'از 291746503 (Demo Administrator)']]);

// --- Console audit ----------------------------------------------------------

it('keeps the summary of an audit row in its own direction, in the table and on the card (C-5, M3-3)', function (string $locale) {
    ConsoleAudit::system('device.update', 'Renamed device 514206873 to "Reception desk"', 'device', '514206873');

    $html = logDesignHtml(ConsoleAuditList::class, $locale);

    expect(substr_count($html, '<bdi dir="ltr">Renamed device 514206873 to &quot;Reception desk&quot;</bdi>'))->toBe(2);
})->with(['en', 'fa']);

it('names the kind of target of an audit row, in the table and on the card (C-18)', function (string $locale, array $names) {
    foreach (array_keys(LOG_DESIGN_TARGETS) as $code) {
        ConsoleAudit::system('user.update', 'Changed the thing called '.$code, $code, 'thing-'.$code);
    }
    ConsoleAudit::system('user.update', 'Changed a thing nobody has a name for', 'widget', 'thing-widget');

    app()->setLocale($locale);
    $html = logDesignMarkup(Livewire::actingAs(User::factory()->admin()->create())->test(ConsoleAuditList::class)->set('perPage', 100)->html());
    $text = logDesignText($html);

    foreach ($names as $code => $name) {
        // The table shows the name under the id; the card the id and the name on one line.
        expect($html)->toContain('<span class="rd-cell-sub">'.$name.'</span>')
            ->and($text)->toContain('thing-'.$code.' · '.$name);

        if (str_contains($code, '_') || str_contains($code, '-')) {
            expect($html)->not->toContain('<span class="rd-cell-sub">'.$code.'</span>');
        }
    }

    // A code the page has no name for is shown as it is stored.
    expect($text)->toContain('thing-widget · widget');
})->with(['English' => ['en', LOG_DESIGN_TARGETS], 'Persian' => ['fa', LOG_DESIGN_TARGETS_FA]]);

it('names every kind of target the console records (C-18)', function () {
    // The third argument of ConsoleAudit::record() and ::system(), where it is written out.
    $recorded = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path()));

    foreach ($files as $file) {
        if ($file->getExtension() === 'php') {
            preg_match_all('/ConsoleAudit::(?:record|system)\(\s*([^,]++),\s*(?>\'(?:[^\']|\\\\)*\'|[^(),]|\([^()]*\))++,\s*\'([a-z_]++)\'/', file_get_contents($file->getPathname()), $matches);
            array_push($recorded, ...$matches[2]);
        }
    }

    $recorded = array_values(array_unique($recorded));

    // The scan reads the calls: it finds the kinds every console records.
    expect($recorded)->toContain('device', 'user', 'customer', 'address_book')
        ->and(array_diff($recorded, array_keys(LOG_DESIGN_TARGETS)))->toBe([]);
});

// --- Alarm log --------------------------------------------------------------

it('shows the sentence of an alarm without the key the client wraps it in (C-18, M3-10)', function () {
    AlarmLog::create(['rustdesk_id' => '123456789', 'typ' => 1, 'info' => '{"message":"More than thirty failed attempts"}']);

    $text = logDesignText(logDesignHtml(AlarmLogList::class));

    expect($text)->toContain('More than thirty failed attempts')
        ->not->toContain('message:');
});

it('shows the record of an alarm as its pairs on the card too, not as raw JSON (M3-10)', function () {
    AlarmLog::create(['rustdesk_id' => '123456789', 'typ' => 100, 'info' => '{"ip":"10.0.0.9","username":"victim"}']);

    $text = logDesignText(logDesignHtml(AlarmLogList::class));

    expect($text)->toContain('ip: 10.0.0.9')
        ->toContain('username: victim')
        ->not->toContain('{');
});

it('keeps the information icon of an alarm card apart from its text (M3-22)', function () {
    AlarmLog::create(['rustdesk_id' => '123456789', 'typ' => 1, 'info' => '{"message":"Rapid access attempts"}']);

    foreach (['en', 'fa'] as $locale) {
        expect(logDesignHtml(AlarmLogList::class, $locale))
            ->toMatch('/<div class="d-flex align-items-start gap-2">\s*<i class="ri-information-line flex-shrink-0"><\/i>/');
    }
});

it('calls the last column of the alarm log a connection (C-17)', function () {
    AlarmLog::create(['rustdesk_id' => '123456789', 'typ' => 1, 'info' => '{}', 'conn_id' => 42]);

    expect(__('logs.conn'))->toBe('Connection')
        ->and(logDesignHtml(AlarmLogList::class))->toContain('<th>Connection</th>');
});

// --- Login log --------------------------------------------------------------

it('shows the system alone where a sign-in has no device id, and no line where it has neither (C-20, M3-9)', function (string $locale) {
    LoginLog::create(['username' => 'ada', 'client' => 'web', 'device_os' => 'macOS', 'ip' => '192.0.2.1', 'successful' => true]);
    LoginLog::create(['username' => 'bob', 'client' => 'web', 'device_id' => '514206873', 'device_os' => 'Windows', 'ip' => '192.0.2.2', 'successful' => true]);
    LoginLog::create(['username' => 'cy', 'client' => 'console', 'ip' => '192.0.2.3', 'successful' => true]);

    $html = logDesignHtml(LoginLogList::class, $locale);

    // The table: the system as the value of the cell, not under a dash.
    expect($html)->toContain('<span class="rd-cell-title">macOS</span>')
        ->toContain('<span class="rd-cell-title">514206873</span>')
        ->toContain('<span class="rd-cell-sub">Windows</span>')
        ->not->toContain('— · macOS')
        // The card: the system; the id with the system; nothing under the third name.
        ->toContain('<span class="rd-mini-sub">macOS</span>')
        ->toContain(' · Windows</span>')
        ->toMatch('/rd-mini-title">cy<\/span>\s*<\/div>/')
        ->not->toContain('rd-mini-sub">—');
})->with(['en', 'fa']);

// --- The four logs together -------------------------------------------------

it('keeps the short values of a log row on one line (C-9)', function () {
    logDesignTransfer();
    ConsoleAudit::system('user.create', 'Created user technician.jane', 'user', 'technician.jane');

    // Two cells each: the time and the sender of a transfer, the time and the operator of an audit row.
    expect(substr_count(logDesignHtml(FileTransferLog::class), '<td class="text-nowrap">'))->toBe(2)
        ->and(substr_count(logDesignHtml(ConsoleAuditList::class), '<td class="text-nowrap">'))->toBe(2);
});

it('says what the row-count select counts, and keeps it from stretching on a phone (M3-8)', function (string $locale, string $twenty, string $hundred) {
    foreach (LOG_DESIGN_LOGS as $component) {
        $html = logDesignHtml($component, $locale);

        // rd-toolbar-rows: the class of the content-sized rule in the stylesheet, read below.
        expect($html)->toContain('<select class="form-select rd-toolbar-narrow rd-toolbar-rows" wire:model.live="perPage"')
            ->toContain('<option value="20">'.$twenty.'</option>')
            ->toContain('<option value="100">'.$hundred.'</option>');
    }
})->with(['English' => ['en', '20 rows', '100 rows'], 'Persian' => ['fa', '۲۰ ردیف', '۱۰۰ ردیف']]);

it('keeps the row-count select to its text on every width, phones included (M3-8)', function () {
    // The theme gives the narrow toolbar controls a share of the row on a phone
    // (flex: 1 1 132px). The rule names both classes, so it outranks that one.
    $css = file_get_contents(public_path('assets/css/mytel.css'));

    expect($css)->toContain('.rd-toolbar-narrow.rd-toolbar-rows {
    flex: 0 0 auto;
    min-width: 7rem;
}');
});

it('gives a phone card the exact moment under the relative one (M3-12)', function (string $locale) {
    $this->travelTo('2026-12-10 10:00:00');
    logDesignTransfer();
    AlarmLog::create(['rustdesk_id' => '395806214', 'typ' => 1, 'info' => '{}']);
    ConsoleAudit::system('user.create', 'Created a user', 'user', 'technician.jane');
    LoginLog::create(['username' => 'ada', 'client' => 'web', 'ip' => '192.0.2.1', 'successful' => true]);
    app()->setLocale($locale);
    $moment = Locale::title(now());

    foreach (LOG_DESIGN_LOGS as $component) {
        expect(logDesignHtml($component, $locale))->toContain('<span class="rd-mini-sub">'.$moment.'</span>');
    }
})->with(['en', 'fa']);

it('names the two date filters of a log screen over the fields, in every language (C-7, M3-6, M3-7)', function (string $locale, bool $persian) {
    app()->setLocale($locale);
    $from = __('logs.from_date');
    $to = __('logs.to_date');
    $wrapper = '<div class="rd-toolbar-filter rd-toolbar-labelled d-flex flex-column gap-1">';

    foreach ([ConnectionLog::class, ...LOG_DESIGN_LOGS] as $component) {
        $html = logDesignHtml($component, $locale);

        expect(substr_count($html, $wrapper))->toBe(2)
            ->and($html)->toContain('<span class="form-label mb-0 d-block">'.$from.'</span>')
            ->toContain('<span class="form-label mb-0 d-block">'.$to.'</span>');

        if ($persian) {
            // A calendar icon where the English field has its picker, the day at the start of the line,
            // and the class that gives the field the corners of the page (it reads from the left).
            expect($html)->toContain('<span class="input-group-text py-0"><i class="ri-calendar-line"></i></span>')
                ->toMatch('/<input type="text" class="form-control rd-jalali-date text-start( is-invalid)? ?" wire:model\.live="dateFromJalali"/')
                ->not->toContain('type="date"');
        } else {
            expect($html)->toContain('type="date"')
                ->not->toContain('ri-calendar-line');
        }
    }
})->with(['Persian' => ['fa', true], 'English' => ['en', false], 'German' => ['de', false]]);

// --- Address books ----------------------------------------------------------

it('keeps the owner of a book apart from the counts under it (C-2)', function (string $locale, string $line) {
    $admin = User::factory()->admin()->create(['username' => 'demo-admin']);
    logDesignBook($admin, 6);

    $html = logDesignHtml(AddressBookManager::class, $locale, $admin);

    expect($html)->toContain('<bdi>demo-admin</bdi>')
        ->and(logDesignText($html))->toContain($line);
})->with(['English' => ['en', 'demo-admin · 6 entries · 0 tags'], 'Persian' => ['fa', 'demo-admin · ۶ مورد · ۰ برچسب']]);

it('gives the row actions of the address book entries room from the time before them (C-8)', function () {
    $admin = User::factory()->admin()->create();
    logDesignBook($admin);

    $html = logDesignHtml(AddressBookManager::class, 'en', $admin);

    expect(substr_count($html, '<td class="text-end rd-rowact rd-rowact-clear">'))->toBe(2)
        ->and(file_get_contents(public_path('assets/css/mytel.css')))->toContain(':root:where([dir="rtl"]) .card .table-responsive .table td.rd-rowact-clear {
    padding-inline-start: 1.25rem;
}');
});

// --- Diagnostics ------------------------------------------------------------

it('keeps the version route of the diagnostics page in its own direction in Persian (C-6)', function (string $locale, bool $persian) {
    $page = $this->actingAs(User::factory()->admin()->create(['locale' => $locale]))->get(route('diagnostics'))->assertOk();

    // In Persian the route is an island of its own direction; every other language prints the sentence as before.
    if ($persian) {
        $page->assertSee('<bdi class="mytel-id">/api/version</bdi>', false);
    } else {
        $page->assertSee('Local version route /api/version is registered.')
            ->assertDontSee('<bdi class="mytel-id">', false);
    }
})->with(['Persian' => ['fa', true], 'English' => ['en', false]]);

it('lets a check card end at its text (M3-13)', function () {
    $html = $this->actingAs(User::factory()->admin()->create())
        ->get(route('diagnostics'))->assertOk()->getContent();

    // One per check, nine checks: a card as tall as its column was growing over the margin under it.
    expect(substr_count($html, '<div class="card h-100 mb-0">'))->toBe(9);
});

it('keeps the two short columns of the version table to their text (M3-14)', function () {
    Device::create(['rustdesk_id' => '1', 'uuid' => 'one', 'status' => Device::STATUS_ACTIVE, 'version' => '1.4.0', 'last_online_at' => now()]);
    Device::create(['rustdesk_id' => '2', 'uuid' => 'two', 'status' => Device::STATUS_ACTIVE, 'version' => '1.3.0', 'last_online_at' => now()->subDays(2)]);

    $html = $this->actingAs(User::factory()->admin()->create())
        ->get(route('diagnostics'))->assertOk()->getContent();

    expect($html)->toContain('<th class="text-nowrap">Client version</th><th class="text-nowrap">Devices</th><th>Status</th>');
});

it('names the action of the export button and says what the version status is measured against (M3-23)', function () {
    expect(__('diagnostics.sanitized_json'))->toBe('Export sanitized JSON')
        ->and(__('diagnostics.version_status_is_relative_to', [], 'fa'))
        ->toBe('وضعیت نسخه نسبت به جدیدترین کلاینت گزارش‌دهنده در این مجموعه سنجیده می‌شود، نه بر اساس نسخه‌های منتشرشده‌ی سازنده.');
});

// --- Copy -------------------------------------------------------------------

it('calls the section of the logs monitoring in Persian (C-12)', function () {
    expect(__('nav.monitor'))->toBe('Monitor')
        ->and(__('nav.monitor', [], 'fa'))->toBe('پایش');

    $this->actingAs(User::factory()->admin()->create(['locale' => 'fa']))
        ->get(route('logs.console'))
        ->assertOk()
        ->assertSee('<li class="rd-nav-title">پایش</li>', false);
});

it('keeps the search hint of the file transfer log short enough for a phone (M3-20)', function () {
    // The hint of the connection log fits a 390 px field: this one is no longer than it.
    expect(mb_strlen(__('logs.search_device_id_from_path', [], 'fa')))
        ->toBeLessThanOrEqual(mb_strlen(__('logs.search_device_id_from_ip', [], 'fa')));
});

// --- The stylesheet ---------------------------------------------------------

it('writes the block the audit added to the theme with logical properties only', function () {
    $css = file_get_contents(public_path('assets/css/mytel.css'));
    $marker = '/* --- logs and diagnostics (design audit 2026-12-12) --- */';

    expect(substr_count($css, $marker))->toBe(1);

    $block = substr($css, strrpos($css, $marker));
    $rules = preg_replace('/\/\*.*?\*\//s', '', $block) ?? $block;

    expect(preg_match('/\b(?:left|right)\b/', $rules))->toBe(0)
        ->and(substr_count($block, '{'))->toBe(substr_count($block, '}'));
});
