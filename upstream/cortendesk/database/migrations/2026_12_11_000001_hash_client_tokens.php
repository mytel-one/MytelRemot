<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client bearer tokens were stored in clear, so a database read or a backup
 * yielded usable credentials. From this release only the sha256 of a token is
 * stored (client_tokens.token_hash). Tokens that already exist are hashed in
 * place, so signed-in clients stay signed in. The plaintext column is kept,
 * empty, only so that code which still names it keeps running until it is
 * updated to read token_hash.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('client_tokens', 'token_hash')) {
            Schema::table('client_tokens', function (Blueprint $table) {
                $table->char('token_hash', 64)->nullable()->after('token');
                $table->unique('token_hash');
            });
        }

        // Done row by row in PHP rather than in SQL so that it runs on every
        // supported database, SQLite included.
        DB::table('client_tokens')
            ->whereNotNull('token')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('client_tokens')
                        ->where('id', $row->id)
                        ->update(['token_hash' => hash('sha256', (string) $row->token), 'token' => null]);
                }
            });

        $tokenColumn = collect(Schema::getColumns('client_tokens'))->firstWhere('name', 'token');

        if ($tokenColumn !== null && ! $tokenColumn['nullable']) {
            Schema::table('client_tokens', function (Blueprint $table) {
                $table->string('token', 64)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // A hash cannot be turned back into a token: after a rollback every
        // client has to sign in again. The nullable column is left as it is.
        Schema::table('client_tokens', function (Blueprint $table) {
            $table->dropUnique(['token_hash']);
            $table->dropColumn('token_hash');
        });
    }
};
