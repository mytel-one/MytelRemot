<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * First-boot security defaults of MyTel Remote. Idempotent — safe to run on
 * every start, because nothing here overwrites what already exists.
 */
class MyTelSecuritySeeder extends Seeder
{
    public function run(): void
    {
        $this->createFirstAdministrator();
        $this->storeSettingDefaults();
    }

    /**
     * Create the first administrator from mytel.admin_username and
     * mytel.admin_password (MYTEL_REMOTE_ADMIN_USERNAME / _PASSWORD), and
     * only while no administrator exists yet.
     *
     * There is no built-in password. Without a configured one that satisfies
     * the password policy nothing is created, and the reason goes to the log.
     */
    private function createFirstAdministrator(): void
    {
        if (User::query()->where('is_admin', true)->exists()) {
            return;
        }

        $username = trim((string) config('mytel.admin_username', 'admin'));
        $password = (string) config('mytel.admin_password');

        if ($password === '') {
            $this->report('No administrator was created: MYTEL_REMOTE_ADMIN_PASSWORD is not set. Set it and run the seeder again.');

            return;
        }

        $errors = Validator::make(
            ['username' => $username, 'password' => $password],
            [
                'username' => ['required', 'string', 'max:255'],
                'password' => ['required', ...PasswordRules::rules()],
            ],
        )->errors();

        if ($errors->isNotEmpty()) {
            $this->report('No administrator was created: MYTEL_REMOTE_ADMIN_PASSWORD does not satisfy the password policy '
                .'(at least '.PasswordRules::minLength().' characters with upper- and lower-case letters and a number).');

            return;
        }

        if (User::query()->where('username', $username)->exists()) {
            $this->report('No administrator was created: the username "'.$username.'" is already taken.');

            return;
        }

        User::create([
            'username' => $username,
            'name' => 'Administrator',
            'password' => $password,
            'is_admin' => true,
            'is_active' => true,
        ]);

        $this->report('Created the first administrator "'.$username.'".', skipped: false);
    }

    /**
     * Store the safe default of a console setting the first time it is
     * needed. An operator's saved choice is never touched.
     */
    private function storeSettingDefaults(): void
    {
        if (Setting::find('require_device_approval') === null) {
            Setting::put('require_device_approval', config('mytel.require_device_approval') ? '1' : '0');
        }
    }

    /** Say it in the container output and in the application log; never the password. */
    private function report(string $message, bool $skipped = true): void
    {
        $skipped ? Log::warning($message) : Log::info($message);

        $this->command?->getOutput()->writeln('<comment>'.config('brand.name').': '.$message.'</comment>');
    }
}
