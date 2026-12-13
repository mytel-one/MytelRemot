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
 *   db-snapshot SOURCE DESTINATION     consistent copy of an SQLite database
 *   integrity-check FILE...            PRAGMA integrity_check on each file
 *
 * The file travels inside the image (installer/lib/ in the repository).
 * SQLite is used through the SQLite3 class: the PDO driver has no online
 * backup, and its SQLite constants are deprecated since PHP 8.5.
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
    // An installation without a container keeps the console below MYTEL_APP_DIR
    // (its tool sets it); in the image it is /app.
    $root = getenv('MYTEL_APP_DIR') ?: '/app';
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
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
        $administrators = Illuminate\Support\Facades\DB::table('users')->where('is_admin', true);
        $user = Illuminate\Support\Facades\DB::table('users')->where('username', $username)->first();
        if ($user !== null && ! $user->is_admin) {
            fail("'$username' is not an administrator.");
        }
        if ($user === null) {
            // An account is made only where none is left that could: when the
            // installation has no administrator at all.
            if ($administrators->exists()) {
                fail("there is no account '$username'.", EXIT_ARGUMENT);
            }
            $account = new App\Models\User(['username' => $username, 'name' => 'Administrator', 'is_admin' => true]);
            $account->password = $password;
            $account->save();
            echo "ok created\n";
            exit(EXIT_OK);
        }
        $account = App\Models\User::query()->where('username', $username)->firstOrFail();
        // The model hashes the password when it is set. revokeAllAccess ends
        // every session, client token and remembered login of the account.
        $account->password = $password;
        $account->save();
        $account->revokeAllAccess();
        echo "ok changed\n";
        exit(EXIT_OK);

    case 'db-snapshot':
        $source = $arguments[0] ?? '';
        $destination = $arguments[1] ?? '';
        if ($source === '' || $destination === '') {
            fail('usage: db-snapshot SOURCE DESTINATION', EXIT_ARGUMENT);
        }
        if (! is_file($source) || ! is_writable(dirname($destination)) || file_exists($destination)) {
            fail("cannot copy '$source' to '$destination': the source must exist and the destination must not.", EXIT_ARGUMENT);
        }
        try {
            // The source is opened for writing as well, because SQLite needs
            // write access to the side files of a database in WAL mode to
            // read it. Nothing is written to the source: the copy is made
            // with SQLite's online backup API, consistent while the
            // application keeps writing.
            $from = new SQLite3($source, SQLITE3_OPEN_READWRITE);
            $to = new SQLite3($destination, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
            $copied = $from->backup($to);
            $from->close();
            $to->close();
        } catch (Throwable $e) {
            @unlink($destination);
            fail('the database could not be copied: '.$e->getMessage());
        }
        if (! $copied) {
            @unlink($destination);
            fail("the database '$source' could not be copied.");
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
                $db = new SQLite3($file, SQLITE3_OPEN_READONLY);
                $result = $db->querySingle('PRAGMA integrity_check');
                $db->close();
            } catch (Throwable $e) {
                $result = 'error: '.$e->getMessage();
            }
            echo(($result === 'ok' ? 'ok ' : 'failed ')."$file".($result === 'ok' ? '' : " ($result)")."\n");
            $failed = $failed || $result !== 'ok';
        }
        exit($failed ? EXIT_FAILED : EXIT_OK);

    default:
        fail('usage: app-tool state | reset-password USERNAME | db-snapshot SOURCE DESTINATION | integrity-check FILE...', EXIT_ARGUMENT);
}
