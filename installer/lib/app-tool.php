<?php

/**
 * MyTel Remote — helper of the management command line tool.
 *
 * Runs inside the application container, as the unprivileged user, and is the
 * only way the tool touches the application's database or users. It never
 * prints a secret: passwords come in on standard input and are not echoed.
 *
 *   state                              JSON: database reachable, administrators
 *   reset-password USERNAME            new password on standard input
 *   db-snapshot [SOURCE] DESTINATION   consistent copy of an SQLite database
 *   integrity-check FILE...            PRAGMA integrity_check on each file
 *
 * The file travels inside the image (installer/lib/ in the repository).
 */

declare(strict_types=1);

const EXIT_OK = 0;
const EXIT_FAILED = 1;
const EXIT_ARGUMENT = 2;

/**
 * The product's password policy: at least 12 characters with letters, upper
 * and lower case, and numbers. Returns a reason, or null when the password
 * can be used.
 */
function password_problem(string $password): ?string
{
    if (strlen($password) < 12) {
        return 'it is shorter than 12 characters';
    }
    if (! preg_match('/[A-Z]/', $password) || ! preg_match('/[a-z]/', $password)) {
        return 'it needs upper-case and lower-case letters';
    }
    if (! preg_match('/[0-9]/', $password)) {
        return 'it needs a number';
    }

    return null;
}

function fail(string $message, int $code = EXIT_FAILED): never
{
    fwrite(STDERR, $message."\n");
    exit($code);
}

function bootstrap_application(): void
{
    require '/app/vendor/autoload.php';
    $app = require '/app/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
}

$command = $argv[1] ?? '';
$arguments = array_slice($argv, 2);

switch ($command) {
    case 'state':
        bootstrap_application();
        $state = ['database' => 'ok', 'users' => 0, 'administrators' => [], 'version' => null];
        try {
            $state['users'] = Illuminate\Support\Facades\DB::table('users')->count();
            $state['administrators'] = Illuminate\Support\Facades\DB::table('users')
                ->where('is_admin', true)->orderBy('username')->pluck('username')->all();
            $state['version'] = config('cortendesk.api_version');
        } catch (Throwable $e) {
            // The reason is for the administrator at the terminal; it names no
            // secret, but may name the database host.
            $state['database'] = 'failed: '.$e->getMessage();
        }
        echo json_encode($state, JSON_UNESCAPED_SLASHES), "\n";
        exit(EXIT_OK);

    case 'reset-password':
        $username = $arguments[0] ?? '';
        if ($username === '' || ! preg_match('/^[A-Za-z0-9._@-]{1,64}$/', $username)) {
            fail('usage: reset-password USERNAME', EXIT_ARGUMENT);
        }
        $password = rtrim(stream_get_contents(STDIN) ?: '', "\r\n");
        if (($reason = password_problem($password)) !== null) {
            fail('the password cannot be used: '.$reason, EXIT_ARGUMENT);
        }
        bootstrap_application();
        $user = Illuminate\Support\Facades\DB::table('users')->where('username', $username)->first();
        if ($user === null) {
            fail("there is no account '$username'.", EXIT_ARGUMENT);
        }
        if (! $user->is_admin) {
            fail("'$username' is not an administrator.", EXIT_ARGUMENT);
        }
        $account = App\Models\User::query()->where('username', $username)->firstOrFail();
        // The model hashes the password when it is set. revokeAllAccess ends
        // every session, client token and remembered login of the account.
        $account->password = $password;
        $account->save();
        $account->revokeAllAccess();
        echo "ok\n";
        exit(EXIT_OK);

    case 'db-snapshot':
        $source = $arguments[0] ?? '';
        $destination = $arguments[1] ?? '';
        if ($destination === '') {
            fail('usage: db-snapshot [SOURCE] DESTINATION', EXIT_ARGUMENT);
        }
        if ($source === '') {
            bootstrap_application();
            $connection = config('database.default');
            if (config("database.connections.$connection.driver") !== 'sqlite') {
                fail('the console does not use SQLite here; give the path of the database to copy.', EXIT_ARGUMENT);
            }
            $source = config("database.connections.$connection.database");
        }
        if (! is_file($source) || ! is_writable(dirname($destination)) || file_exists($destination)) {
            fail("cannot copy '$source' to '$destination': the source must exist and the destination must not.", EXIT_ARGUMENT);
        }
        try {
            $from = new PDO('sqlite:'.$source, null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READWRITE]);
            $to = new PDO('sqlite:'.$destination);
            // SQLite's online backup API: a consistent copy while the
            // application keeps writing.
            $from->backup($to);
        } catch (Throwable $e) {
            @unlink($destination);
            fail('the database could not be copied: '.$e->getMessage());
        }
        echo 'ok '.filesize($destination)."\n";
        exit(EXIT_OK);

    case 'integrity-check':
        if ($arguments === []) {
            fail('usage: integrity-check FILE...', EXIT_ARGUMENT);
        }
        $failed = false;
        foreach ($arguments as $file) {
            if (! is_file($file)) {
                echo "missing $file\n";
                $failed = true;
                continue;
            }
            try {
                // Opened read-only: the check never changes the database. (SQLite
                // may still create its -wal and -shm side files beside it.)
                $pdo = new PDO('sqlite:file:'.rawurlencode($file).'?mode=ro', null, null, [
                    PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                $result = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            } catch (Throwable $e) {
                $result = 'error: '.$e->getMessage();
            }
            echo(($result === 'ok' ? 'ok ' : 'failed ')."$file".($result === 'ok' ? '' : " ($result)")."\n");
            $failed = $failed || $result !== 'ok';
        }
        exit($failed ? EXIT_FAILED : EXIT_OK);

    default:
        fail('usage: app-tool state | reset-password USERNAME | db-snapshot [SOURCE] DESTINATION | integrity-check FILE...', EXIT_ARGUMENT);
}
