<?php

use App\Livewire\ConnectionLog;
use App\Livewire\FileTransferLog;
use App\Livewire\LoginLogList;
use App\Models\AuditConnection;
use App\Models\User;
use Database\Factories\UserFactory;
use Livewire\Livewire;

function logScreensUser(): User
{
    return User::create([
        'username' => 'log-tester',
        'password' => UserFactory::PASSWORD,
        'is_admin' => true,
    ]);
}

it('renders the connection log page', function () {
    $this->actingAs(logScreensUser())
        ->get(route('logs.connections'))
        ->assertOk()
        ->assertSeeLivewire(ConnectionLog::class);
});

it('renders the file transfer log page', function () {
    $this->actingAs(logScreensUser())
        ->get(route('logs.file-transfers'))
        ->assertOk()
        ->assertSeeLivewire(FileTransferLog::class);
});

it('renders the login log page', function () {
    $this->actingAs(logScreensUser())
        ->get(route('logs.logins'))
        ->assertOk()
        ->assertSeeLivewire(LoginLogList::class);
});

it('filters the connection log by rustdesk id', function () {
    AuditConnection::create([
        'action' => 'close',
        'rustdesk_id' => '123456789',
        'from_peer' => '111222333',
        'from_name' => 'ops-laptop',
        'ip' => '203.0.113.10',
        'conn_type' => 0,
    ]);
    AuditConnection::create([
        'action' => 'close',
        'rustdesk_id' => '987654321',
        'from_peer' => '444555666',
        'from_name' => 'helpdesk-01',
        'ip' => '198.51.100.7',
        'conn_type' => 0,
    ]);

    Livewire::actingAs(logScreensUser())
        ->test(ConnectionLog::class)
        ->set('search', '123456789')
        ->assertSee('123456789')
        ->assertDontSee('987654321');
});

it('exports the connection log as csv', function () {
    AuditConnection::create([
        'action' => 'close',
        'rustdesk_id' => '123456789',
        'from_peer' => '111222333',
        'from_name' => 'ops-laptop',
        'ip' => '203.0.113.10',
        'conn_type' => 1,
    ]);

    Livewire::actingAs(logScreensUser())
        ->test(ConnectionLog::class)
        ->call('export')
        ->assertFileDownloaded('connection-log.csv');
});

it('labels every documented session type and keeps unknown ones readable', function () {
    expect(AuditConnection::typeLabel(0))->toBe('Remote Control')
        ->and(AuditConnection::typeLabel(3))->toBe('View Camera')
        ->and(AuditConnection::typeLabel(4))->toBe('Terminal')
        ->and(AuditConnection::typeLabel(9))->toBe('Type 9');

    foreach ([3 => 'View Camera', 4 => 'Terminal', 9 => 'Type 9'] as $type => $label) {
        AuditConnection::create([
            'action' => 'close',
            'rustdesk_id' => '1000'.$type,
            'from_peer' => '111222333',
            'from_name' => 'ops-laptop',
            'ip' => '203.0.113.10',
            'conn_type' => $type,
        ]);
    }

    Livewire::actingAs(logScreensUser())
        ->test(ConnectionLog::class)
        ->assertSee('View Camera')
        ->assertSee('Terminal')
        ->assertSee('Type 9');
});

it('writes the length of a session in words, not in the short units of the library', function () {
    $this->travelTo('2026-12-10 10:00:00');

    // Closed four, and one hour and fourteen, minutes after they opened.
    // "4m" reads as a length.
    foreach ([['123456789', 4], ['987654321', 74]] as $i => [$id, $minutes]) {
        AuditConnection::create([
            'action' => 'close',
            'conn_id' => $i + 1,
            'rustdesk_id' => $id,
            'from_peer' => '111222333',
            'conn_type' => 0,
            'closed_at' => now()->addMinutes($minutes),
        ]);
    }

    // "4m" is looked for in what the page says; the state of the Livewire components
    // on it is random text in which it turned up by chance (DEF-088).
    $component = Livewire::actingAs(logScreensUser())
        ->test(ConnectionLog::class)
        ->assertSee('4 minutes')
        ->assertSee('1 hour 14 minutes');

    $html = (string) preg_replace('/ wire:[a-z]+="[^"]*"/', '', $component->html());
    expect(strip_tags($html))->not->toContain('4m');
});

it('says what the page size of the connection log counts', function () {
    expect(trans_choice('common.count_rows', 1))->toBe('1 row');

    $this->actingAs(logScreensUser())
        ->get(route('logs.connections'))
        ->assertOk()
        ->assertSee('<option value="20">20 rows</option>', false)
        ->assertSee('<option value="50">50 rows</option>', false)
        ->assertSee('<option value="100">100 rows</option>', false);
});

it('offers the CSV of the connection log as a secondary action, as the devices page does', function () {
    $this->actingAs(logScreensUser())
        ->get(route('logs.connections'))
        ->assertOk()
        ->assertSee('<button type="button" class="btn btn-outline-light" wire:click="export">', false);
});
