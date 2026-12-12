<?php

use App\Models\AlarmLog;
use App\Models\AuditConnection;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\User;

/*
 * The pages the console shows a Persian reader: the dashboard with its
 * numbers and its charts, the device list, two log screens and the account
 * page, each with the digits of Persian and the days of the Jalali calendar,
 * while an id, a version or an IP keeps its Latin digits. The same pages in
 * English are what they were.
 */

function persianPagesAdmin(string $locale = 'fa'): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

/** A device as a client reports it; made at the moment the test has travelled to. */
function persianPagesDevice(int $n, string $os = 'Windows 10', string $version = '1.4.2', bool $online = false): Device
{
    return Device::create([
        'rustdesk_id' => (string) (910000000 + $n),
        'uuid' => "persian-pages-$n",
        'status' => Device::STATUS_ACTIVE,
        'hostname' => "host-$n",
        'os' => $os,
        'username' => 'user',
        'version' => $version,
        'last_online_at' => $online ? now() : null,
    ]);
}

/** A closed remote-control session at the moment the test has travelled to. */
function persianPagesSession(int $n): void
{
    AuditConnection::create([
        'action' => 'close', 'conn_id' => $n, 'rustdesk_id' => '910000001', 'from_peer' => '111222333', 'conn_type' => 0,
    ]);
}

/**
 * Eleven devices (seven on Windows, three on Linux, one that reported
 * neither; three online), five sessions today and two yesterday, and one
 * alarm of a type the console has no name for (42). Everything on 19 Azar 1405.
 */
function persianPagesDashboard(): void
{
    test()->travelTo('2026-12-10 14:30:00');

    for ($n = 1; $n <= 11; $n++) {
        persianPagesDevice($n, $n <= 7 ? 'Windows 10' : ($n <= 10 ? 'Linux Ubuntu' : ''), $n <= 10 ? '1.4.2' : '', $n <= 3);
    }

    test()->travelTo('2026-12-10 10:00:00');
    persianPagesSession(1);
    persianPagesSession(2);
    persianPagesSession(3);
    persianPagesSession(4);
    persianPagesSession(5);

    test()->travelTo('2026-12-09 10:00:00');
    persianPagesSession(6);
    persianPagesSession(7);

    test()->travelTo('2026-12-10 10:00:00');
    AlarmLog::create(['rustdesk_id' => '910000001', 'typ' => 42, 'info' => '{}']);

    test()->travelTo('2026-12-10 14:30:00');
}

/** The data a chart of the dashboard was handed, as the script in the page receives it. */
function persianPagesChartData(string $html, string $variable): mixed
{
    preg_match('/var '.$variable.' = (\{.*?|\[.*?|null);\n/s', $html, $match);

    return json_decode($match[1] ?? 'null', true);
}

it('shows the dashboard of a Persian reader in Persian digits and on the Jalali calendar', function () {
    persianPagesDashboard();

    $html = $this->actingAs(persianPagesAdmin())->get(route('overview'))->assertOk()->getContent();

    // The counters and the sentences around them.
    expect($html)->toContain('<div class="rd-stat-value">۱۱</div>')
        ->toContain('<div class="rd-stat-value">۵</div>')
        ->toContain('<div class="rd-stat-value">۱</div>')
        ->toContain('۱۱ نسبت به ۱۴ روز گذشته')
        ->toContain('۲۷ درصد از کل دستگاه‌ها')
        ->toContain('۳ نسبت به دیروز')
        // The range of the connections chart.
        ->toContain('>۱۴ روز</a>')
        ->toContain('>۳۰ روز</a>')
        ->toContain('>۹۰ روز</a>')
        ->not->toContain('14D')
        // The platform mix and the client versions: counts and shares in Persian digits.
        ->toContain('<span class="rd-legend-label">ویندوز</span>')
        ->toContain('<span class="rd-legend-count">۷</span>')
        ->toContain('<span class="rd-legend-pct">۶۴٪</span>')
        ->toContain('<span class="rd-legend-label">نامشخص</span>')
        ->toContain('۲ نسخه‌ی پرکاربرد')
        ->toContain('<span class="rd-barlist-label">1.4.2</span>')
        ->toContain('<span class="rd-barlist-count">۱۰</span>')
        ->toContain('<span class="rd-barlist-pct">۹۱٪</span>')
        ->not->toContain('>unknown<')
        // One name for the alarms, on the tile and on the card.
        ->toContain('<div class="rd-stat-label">هشدارهای شبانه‌روزی</div>')
        ->toContain('<h2 class="card-title">هشدارها</h2>')
        ->not->toContain('<h2 class="card-title">اعلان‌ها</h2>')
        // The script mirrors the chart from this flag: Persian reads it from the right.
        ->toContain('var chartRtl = true;')
        // The last alarm: its device keeps its Latin id, its time is a Jalali day.
        ->toContain('<bdi class="mytel-id">910000001</bdi>')
        ->toContain('نوع 42')
        ->toContain('title="۱۴۰۵/۰۹/۱۹ ۱۰:۰۰ · 2026-12-10 10:00:00"');

    // The connections chart: fourteen days up to this one, named in Azar.
    $chart = persianPagesChartData($html, 'connectionData');

    expect($chart['labels'])->toHaveCount(14)
        ->and($chart['labels'][0])->toBe('۶ آذر')
        ->and($chart['labels'][13])->toBe('۱۹ آذر')
        ->and($chart['dates'][13])->toBe('۱۹ آذر ۱۴۰۵')
        ->and($chart['series'][0]['data'][13])->toBe(5)
        ->and($chart['series'][0]['data'][12])->toBe(2)
        ->and(persianPagesChartData($html, 'numberFormat'))->toBe(['digits' => '۰۱۲۳۴۵۶۷۸۹', 'thousands' => '٬', 'decimal' => '٫']);

    // A session is in progress, not "being done".
    expect(__('overview.none_in_progress'))->toBe('هیچ نشستی در جریان نیست');
});

it('shows the dashboard of an English reader as it always did', function () {
    persianPagesDashboard();

    $html = $this->actingAs(persianPagesAdmin('en'))->get(route('overview'))->assertOk()->getContent();
    $chart = persianPagesChartData($html, 'connectionData');

    expect($html)->toContain('<div class="rd-stat-value">11</div>')
        ->toContain('11 vs last 14 days')
        ->toContain('27% of the fleet')
        ->toContain('3 vs yesterday')
        ->toContain('>14D</a>')
        ->toContain('<span class="rd-legend-pct">64%</span>')
        ->toContain('Top 2 in use')
        ->toContain('<span class="rd-barlist-label">unknown</span>')
        ->toContain('<span class="rd-barlist-count">10</span>')
        ->toContain('910000001')
        ->toContain('Type 42')
        ->toContain('title="2026-12-10 10:00:00"')
        // The chart keeps reading from the left.
        ->toContain('var chartRtl = false;')
        ->not->toContain('۱۱')
        ->and($chart['labels'][0])->toBe('Nov 27')
        ->and($chart['labels'][13])->toBe('Dec 10')
        // The full days of the tooltip are only handed to a Persian page.
        ->and($chart)->not->toHaveKey('dates')
        ->and(persianPagesChartData($html, 'numberFormat'))->toBeNull()
        ->and(__('overview.none_in_progress'))->toBe('No session in progress');
});

it('shows the device list of a Persian reader with Persian counts, Jalali days and Latin identifiers', function () {
    $this->travelTo('2026-12-10 14:30:00');

    for ($n = 1; $n <= 11; $n++) {
        persianPagesDevice($n, 'Windows 10', $n <= 10 ? '1.4.2' : '', $n <= 3);
    }

    // First seen is a column an administrator can choose; on here to see its day.
    $admin = persianPagesAdmin();
    $admin->forceFill(['devices_columns' => ['device', 'version', 'ip', 'first_seen', 'last_seen']])->save();

    $html = $this->actingAs($admin->fresh())->get(route('devices'))->assertOk()->getContent();

    expect($html)->toContain('<span class="rd-chip-value">۱۱</span>')
        ->toContain('<span class="rd-chip-value">۳</span>')
        ->toContain('>910000011</a>')
        ->toContain('<span class="badge bg-secondary-subtle text-secondary">1.4.2</span>')
        ->toContain('title="۱۴۰۵/۰۹/۱۹ ۱۴:۳۰ · 2026-12-10 14:30:00">۱۴۰۵/۰۹/۱۹</span>')
        // The toggle that holds the filters on a phone is named in Persian.
        ->toContain('<i class="ri-filter-3-line"></i>فیلترها')
        ->not->toContain('>2026-12-10<');
});

it('shows the device list of an English reader as it always did', function () {
    $this->travelTo('2026-12-10 14:30:00');
    persianPagesDevice(1);
    $admin = persianPagesAdmin('en');
    $admin->forceFill(['devices_columns' => ['device', 'version', 'first_seen']])->save();

    $this->actingAs($admin->fresh())
        ->get(route('devices'))
        ->assertOk()
        ->assertSee('<span class="rd-chip-value">1</span>', false)
        ->assertSee('>910000001</a>', false)
        ->assertSee('<span class="badge bg-secondary-subtle text-secondary">1.4.2</span>', false)
        ->assertSee('title="2026-12-10 14:30:00">2026-12-10</span>', false);
});

it('shows two log screens of a Persian reader with Jalali days, Persian page numbers and Latin identifiers', function (string $route, callable $fill, string $rowsOption) {
    $this->travelTo('2026-12-10 10:00:00');
    $fill();
    app()->setLocale('fa');

    $this->actingAs(persianPagesAdmin())
        ->get(route($route))
        ->assertOk()
        ->assertSee($rowsOption, false)
        ->assertSee('title="۱۴۰۵/۰۹/۱۹ ۱۰:۰۰ · 2026-12-10 10:00:00"', false)
        ->assertSee('>123456789<', false)
        ->assertDontSee('title="2026-12-10 10:00:00"', false);
})->with([
    // The option says what the number counts, on both pages (design audit 2026-12-12).
    'connection log' => ['logs.connections', function () {
        persianPagesSession(1);
        AuditConnection::where('conn_id', 1)->update(['rustdesk_id' => '123456789']);
    }, '<option value="20">۲۰ ردیف</option>'],
    'console audit' => ['logs.console', function () {
        ConsoleAudit::system('user.create', 'Created a user', 'user', '123456789');
    }, '<option value="20">۲۰ ردیف</option>'],
]);

it('shows the account of a Persian reader with the day its second factor was enabled on', function () {
    $this->travelTo('2026-07-27 10:00:00');
    $admin = persianPagesAdmin();
    $admin->forceFill(['totp_enabled' => true, 'totp_confirmed_at' => now()])->save();

    $html = $this->actingAs($admin->fresh())->get('/account')->assertOk()->getContent();

    // The 5th of Mordad 1405.
    expect($html)->toContain('از ۱۴۰۵/۰۵/۰۵ فعال است')
        ->not->toContain('2026-07-27');
});

it('shows the account of an English reader as it always did', function () {
    $this->travelTo('2026-07-27 10:00:00');
    $admin = persianPagesAdmin('en');
    $admin->forceFill(['totp_enabled' => true, 'totp_confirmed_at' => now()])->save();

    $this->actingAs($admin->fresh())->get('/account')->assertOk()->assertSee('Enabled since 2026-07-27.');
});
