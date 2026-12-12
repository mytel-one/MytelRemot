<?php

use App\Models\AlarmLog;
use App\Models\AuditConnection;
use App\Models\Device;
use App\Models\User;

/*
 * The cards of the overview page in English: what each one says, and where
 * the one action of a short card stands. The same page in Persian is in
 * tests/Feature/MyTel/Localization/PersianPagesTest.php.
 */

function overviewDevice(int $n): Device
{
    return Device::create([
        'rustdesk_id' => (string) (920000000 + $n),
        'uuid' => "overview-cards-$n",
        'status' => Device::STATUS_ACTIVE,
        'hostname' => "host-$n",
        'os' => 'Windows 10',
        'username' => 'user',
        'version' => '1.4.2',
    ]);
}

/** A closed remote-control session, carried the way its row says. */
function overviewSession(int $n, ?string $path = null): void
{
    AuditConnection::create([
        'action' => 'close', 'conn_id' => $n, 'rustdesk_id' => '920000001', 'from_peer' => '111222333', 'conn_type' => 0, 'path' => $path,
    ]);
}

/** Where in the page the action named stands: under the content of its card, pinned to its foot. False when it does not. */
function overviewFootAction(string $html, string $label): int|false
{
    $found = preg_match('/<div class="mt-auto pt-3">\s*<a href="[^"]+" class="btn btn-sm btn-outline-light">'.preg_quote($label, '/').'<\/a>/', $html, $match, PREG_OFFSET_CAPTURE);

    return $found ? $match[0][1] : false;
}

it('draws no bar for a way of connecting that nobody used', function () {
    overviewDevice(1);
    overviewSession(1, 'punch');

    $html = $this->actingAs(User::factory()->admin()->create())->get(route('overview'))->assertOk()->getContent();

    // Relay, LAN and unknown stay at 0. A fill of 0 % drew a stray tick at
    // the start of the track.
    expect(preg_match_all('/<span class="rd-barlist-track">\s*<\/span>/', $html))->toBe(3)
        ->and(preg_match_all('/<span class="rd-barlist-fill" style="width: 100%"><\/span>/', $html))->toBe(1)
        ->and(overviewFootAction($html, 'View the connection log'))->toBeGreaterThan(0);
});

it('lets the name of an alarm wrap instead of cutting it', function () {
    $device = overviewDevice(1);
    $alarm = AlarmLog::create(['rustdesk_id' => $device->rustdesk_id, 'uuid' => 'ov-a1', 'typ' => 1, 'info' => '{}']);

    // One line with an ellipsis lost the threshold of the alarm.
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('overview'))
        ->assertOk()
        ->assertSee('<h2 class="card-title">Alarms</h2>', false)
        ->assertSee('<span class="rd-cell-title">'.e($alarm->typeLabel()).'</span>', false)
        ->assertDontSee('<h2 class="card-title">Alerts</h2>', false);
});

it('stands the one action of the short cards under what they list, at their foot', function () {
    overviewDevice(1);
    AlarmLog::create(['rustdesk_id' => '920000001', 'uuid' => 'ov-a1', 'typ' => 1, 'info' => '{}']);

    $html = $this->actingAs(User::factory()->admin()->create())->get(route('overview'))->assertOk()->getContent();

    // The header of Client Versions holds its title and its subtitle only:
    // a link there dropped to a third line in Persian.
    expect($html)->toContain('<h2 class="card-title">Client Versions</h2>')
        ->and($html)->toContain('<div class="rd-card-sub">Top 1 in use</div>')
        ->and(overviewFootAction($html, 'All devices'))->toBeGreaterThan(strpos($html, '<div id="chart-versions">'))
        ->and(overviewFootAction($html, 'Alarm log'))->toBeGreaterThan(strpos($html, '<ul class="rd-feed">'));
});

it('tells the connections chart which way the page reads', function () {
    overviewDevice(1);
    overviewSession(1);

    // The script mirrors the chart from this flag; an English page reads
    // from the left, as before.
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('overview'))
        ->assertOk()
        ->assertSee('var chartRtl = false;', false);
});
