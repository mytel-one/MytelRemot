<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The client token of a RustDesk-client single sign-on is stored encrypted
 * (OidcAuthRequest::access_token; DEF-012) until the client polls for it. An
 * encrypted payload is several times the length of the 48-character token, so
 * the 64-character column becomes text.
 *
 * A token that is on disk already was stored in clear. Nothing deletes a
 * request whose client never came back for it, so such a token would have
 * stayed a usable credential on disk. Those rows are encrypted in place, row
 * by row in PHP rather than in SQL so that it runs on every supported
 * database, and a sign-in in flight across the upgrade completes.
 *
 * This needs the application key, as the application itself does.
 */
return new class extends Migration
{
    public function up(): void
    {
        $column = collect(Schema::getColumns('oidc_auth_requests'))->firstWhere('name', 'access_token');

        if ($column !== null && ($column['type'] ?? null) !== 'text') {
            Schema::table('oidc_auth_requests', function (Blueprint $table) {
                $table->text('access_token')->nullable()->change();
            });
        }

        DB::table('oidc_auth_requests')
            ->whereNotNull('access_token')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    try {
                        Crypt::decryptString((string) $row->access_token);
                    } catch (DecryptException) {
                        // Stored in clear: the token exactly as its client must receive it.
                        DB::table('oidc_auth_requests')
                            ->where('id', $row->id)
                            ->update(['access_token' => Crypt::encryptString((string) $row->access_token)]);
                    }
                }
            });
    }

    public function down(): void
    {
        // The old column cannot hold what this one holds now, and there is no
        // way back to clear: after a rollback every sign-in in flight starts
        // again.
        DB::table('oidc_auth_requests')->update(['access_token' => null]);

        Schema::table('oidc_auth_requests', function (Blueprint $table) {
            $table->string('access_token', 64)->nullable()->change();
        });
    }
};
