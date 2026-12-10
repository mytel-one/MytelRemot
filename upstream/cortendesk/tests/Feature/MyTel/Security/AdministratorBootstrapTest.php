<?php

use App\Models\Device;
use App\Models\Setting;
use App\Models\User;
use Database\Factories\UserFactory;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DockerSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| First administrator and first-boot security defaults
|--------------------------------------------------------------------------
| There is no built-in administrator password. The seeders create the first
| administrator only from MYTEL_REMOTE_ADMIN_USERNAME / _PASSWORD, only while
| no administrator exists, and only with a password that satisfies the policy.
*/

beforeEach(function () {
    // Every line the application logs during the test, by level, instead of
    // the real logger.
    Log::swap(new class
    {
        /** @var array<int, array{0: string, 1: mixed}> */
        public array $lines = [];

        public function __call($level, $arguments)
        {
            $this->lines[] = [(string) $level, $arguments[0] ?? null];

            return null;
        }
    });

    config([
        'mytel.admin_username' => 'admin',
        'mytel.admin_password' => null,
    ]);
});

/** The messages logged at a level. */
function loggedMessages(string $level): array
{
    return array_values(array_map(
        fn ($line) => $line[1],
        array_filter(Log::getFacadeRoot()->lines, fn ($line) => $line[0] === $level),
    ));
}

/** Assert the fixture password appears in no log line at all. */
function expectPasswordNotLogged(): void
{
    foreach (Log::getFacadeRoot()->lines as [$level, $message]) {
        expect(json_encode($message))->not->toContain(UserFactory::PASSWORD);
    }
}

it('creates no administrator at all without a configured password', function () {
    $this->seed(DockerSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(loggedMessages('warning'))->toHaveCount(1)
        ->and(loggedMessages('warning')[0])->toContain('MYTEL_REMOTE_ADMIN_PASSWORD is not set');
});

it('creates the first administrator from the configured credentials and nothing else', function () {
    config(['mytel.admin_password' => UserFactory::PASSWORD]);

    $this->seed(DockerSeeder::class);

    $admin = User::query()->where('is_admin', true)->sole();

    expect($admin->username)->toBe('admin')
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check(UserFactory::PASSWORD, $admin->password))->toBeTrue()
        ->and($admin->getAttributes()['password'])->not->toBe(UserFactory::PASSWORD)
        ->and(User::query()->count())->toBe(1)
        ->and(Device::withTrashed()->count())->toBe(0)
        ->and(loggedMessages('info'))->toHaveCount(1)
        ->and(loggedMessages('info')[0])->toContain('Created the first administrator "admin"')
        ->and(loggedMessages('warning'))->toBe([]);

    expectPasswordNotLogged();
});

it('takes the administrator username from the configuration', function () {
    config(['mytel.admin_username' => 'ops', 'mytel.admin_password' => UserFactory::PASSWORD]);

    $this->seed(DockerSeeder::class);

    expect(User::query()->where('is_admin', true)->sole()->username)->toBe('ops');
});

it('refuses a configured password that breaks the policy', function () {
    config(['mytel.admin_password' => 'changeme']);

    $this->seed(DockerSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(loggedMessages('warning'))->toHaveCount(1)
        ->and(loggedMessages('warning')[0])->toContain('does not satisfy the password policy');

    foreach (Log::getFacadeRoot()->lines as [, $message]) {
        expect($message)->not->toContain('changeme');
    }
});

it('never repeats itself while an administrator exists', function () {
    config(['mytel.admin_password' => UserFactory::PASSWORD]);
    $this->seed(DockerSeeder::class);
    $admin = User::query()->where('is_admin', true)->sole();

    // Another pair of credentials in the configuration later on changes nothing.
    config(['mytel.admin_username' => 'second', 'mytel.admin_password' => UserFactory::FORMER_PASSWORD]);
    $this->seed(DockerSeeder::class);

    expect(User::query()->where('is_admin', true)->count())->toBe(1)
        ->and($admin->fresh()->username)->toBe('admin')
        ->and(Hash::check(UserFactory::PASSWORD, $admin->fresh()->password))->toBeTrue()
        ->and(loggedMessages('info'))->toHaveCount(1);
});

it('creates the administrator when users exist but none is an administrator', function () {
    $user = User::factory()->create();
    config(['mytel.admin_password' => UserFactory::PASSWORD]);

    $this->seed(DockerSeeder::class);

    expect($user->fresh()->is_admin)->toBeFalse()
        ->and(User::query()->where('is_admin', true)->sole()->username)->toBe('admin');
});

it('skips, without touching the account, when the username is already taken', function () {
    $user = User::factory()->create(['username' => 'admin']);
    config(['mytel.admin_password' => UserFactory::PASSWORD]);

    $this->seed(DockerSeeder::class);

    expect($user->fresh()->is_admin)->toBeFalse()
        ->and(User::query()->count())->toBe(1)
        ->and(loggedMessages('warning'))->toHaveCount(1)
        ->and(loggedMessages('warning')[0])->toContain('already taken');
});

it('keeps the same first-boot rules when the development seeder runs', function () {
    // No password configured: the demo data arrives, but no administrator.
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0)
        ->and(Device::withTrashed()->count())->toBeGreaterThan(0)
        ->and(loggedMessages('warning'))->toHaveCount(1)
        ->and(loggedMessages('warning')[0])->toContain('MYTEL_REMOTE_ADMIN_PASSWORD is not set');
});

it('creates only the configured administrator when the development seeder runs', function () {
    config(['mytel.admin_username' => 'dev', 'mytel.admin_password' => UserFactory::PASSWORD]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->sole();

    expect($admin->username)->toBe('dev')
        ->and($admin->is_admin)->toBeTrue()
        ->and(Hash::check(UserFactory::PASSWORD, $admin->password))->toBeTrue();
});

it('lets the first administrator sign in', function () {
    config(['mytel.admin_password' => UserFactory::PASSWORD]);
    $this->seed(DockerSeeder::class);

    $this->post(route('login.attempt'), ['username' => 'admin', 'password' => UserFactory::PASSWORD])
        ->assertRedirect(route('overview'));
});

// --- First-boot setting defaults --------------------------------------------

it('switches the device approval gate on the first time it is needed', function () {
    expect(Setting::get('require_device_approval'))->toBeNull();

    $this->seed(DockerSeeder::class);

    expect(Setting::get('require_device_approval'))->toBe('1')
        ->and(Device::approvalGateEnabled())->toBeTrue();
});

it('keeps an operator decision about the approval gate', function () {
    Setting::put('require_device_approval', '0');

    $this->seed(DockerSeeder::class);

    expect(Setting::get('require_device_approval'))->toBe('0')
        ->and(Device::approvalGateEnabled())->toBeFalse();
});

it('can be told to start with the approval gate off', function () {
    config(['mytel.require_device_approval' => false]);

    $this->seed(DockerSeeder::class);

    expect(Setting::get('require_device_approval'))->toBe('0');
});
