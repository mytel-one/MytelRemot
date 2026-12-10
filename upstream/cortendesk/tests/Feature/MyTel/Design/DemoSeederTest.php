<?php

use App\Models\AddressBook;
use App\Models\AddressBookEntry;
use App\Models\AlarmLog;
use App\Models\AuditConnection;
use App\Models\AuditFileTransfer;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\LoginLog;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;

/*
 * The demo seeder writes made-up records and may only do so on a local SQLite
 * database: never on a real installation.
 */

it('refuses to run in the test environment', function () {
    expect(DemoSeeder::allowed())->toBeFalse();

    expect(fn () => (new DemoSeeder)->run())
        ->toThrow(LogicException::class, 'APP_ENV=local')
        ->and(fn () => (new DemoSeeder)->pulse())
        ->toThrow(LogicException::class);
});

it('is allowed only for a local environment with an SQLite file', function () {
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.driver' => 'sqlite',
        'database.connections.sqlite.database' => '/tmp/demo.sqlite',
    ]);

    app()->detectEnvironment(fn () => 'production');
    expect(DemoSeeder::allowed())->toBeFalse();

    app()->detectEnvironment(fn () => 'local');
    expect(DemoSeeder::allowed())->toBeTrue();

    config(['database.connections.sqlite.database' => ':memory:']);
    expect(DemoSeeder::allowed())->toBeFalse();

    config(['database.connections.sqlite.database' => '']);
    expect(DemoSeeder::allowed())->toBeFalse();

    config(['database.connections.sqlite.database' => '/tmp/demo.sqlite', 'database.connections.sqlite.driver' => 'mysql']);
    expect(DemoSeeder::allowed())->toBeFalse();

    config(['database.connections.sqlite.driver' => 'sqlite', 'database.default' => 'mysql']);
    expect(DemoSeeder::allowed())->toBeFalse();

    app()->detectEnvironment(fn () => 'testing');
});

it('creates the demo records once it is allowed', function () {
    if (! extension_loaded('pdo_sqlite')) {
        $this->markTestSkipped('pdo_sqlite is not available.');
    }

    $file = tempnam(sys_get_temp_dir(), 'mytel-demo-').'.sqlite';
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $file,
    ]);

    Artisan::call('migrate', ['--force' => true]);
    app()->detectEnvironment(fn () => 'local');
    config(['mytel.demo_password' => 'demo-password-for-the-test']);

    try {
        $online = storage_path(DemoSeeder::ONLINE_FILE);
        @unlink($online);

        (new DemoSeeder)->run();

        expect(Device::query()->count())->toBe(12)
            ->and(Device::query()->where('status', 'pending')->count())->toBe(1)
            ->and(DeviceGroup::query()->count())->toBe(3)
            ->and(AddressBook::query()->count())->toBe(1)
            ->and(AddressBookEntry::query()->count())->toBe(6)
            ->and(AuditConnection::query()->count())->toBeGreaterThan(30)
            ->and(AuditFileTransfer::query()->count())->toBe(6)
            ->and(AlarmLog::query()->count())->toBe(3)
            ->and(ConsoleAudit::query()->count())->toBe(8)
            ->and(LoginLog::query()->count())->toBe(12)
            ->and(User::query()->where('username', 'demo-admin')->exists())->toBeTrue()
            ->and(is_file($online))->toBeTrue();

        // Every address of the demo is a whole one. The records of the logs once
        // joined a network that carried its dot already: "192.0.2..44".
        $addresses = collect([
            ...Device::query()->pluck('last_online_ip'),
            ...AuditConnection::query()->pluck('ip'),
            ...AuditFileTransfer::query()->pluck('ip'),
            ...ConsoleAudit::query()->pluck('ip'),
        ])->filter()->unique();

        expect($addresses)->not->toBeEmpty()
            ->and($addresses->filter(fn (string $ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false))->toHaveCount(0);

        $kept = json_decode((string) file_get_contents($online), true);
        Device::query()->whereIn('rustdesk_id', $kept)->update(['last_online_at' => now()->subHour()]);

        (new DemoSeeder)->pulse();

        expect(Device::query()->whereIn('rustdesk_id', $kept)->where('last_online_at', '>=', now()->subSeconds(60))->count())->toBe(count($kept));
    } finally {
        @unlink($online ?? '');
        @unlink($file);
        config(['mytel.demo_password' => '']);
    }
});

it('uses only documentation addresses and made-up names', function () {
    $source = file_get_contents(base_path('database/seeders/DemoSeeder.php'));

    // Addresses are assembled from a quoted network and a host number. The
    // quoted networks are exactly the documentation ones, and any address
    // written out in full belongs to them too.
    preg_match_all("/'(\d{1,3}\.\d{1,3}\.\d{1,3})\.'/", $source, $prefixes);
    preg_match_all('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $source, $addresses);
    $networks = array_map(fn (string $ip) => implode('.', array_slice(explode('.', $ip), 0, 3)), $addresses[0]);

    expect(array_values(array_unique($prefixes[1])))->toBe(['192.0.2', '198.51.100', '203.0.113'])
        ->and(array_diff($networks, ['192.0.2', '198.51.100', '203.0.113']))->toBe([])
        ->and($source)->not->toContain('192.168.')
        ->not->toContain('password_hash')
        ->not->toContain('Hash::make');
});
