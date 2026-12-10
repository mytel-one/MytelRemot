<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revocation of admin API tokens (ADR-006 automation API, /api/v1/tokens).
 *
 * `revoked_at` is null on every row that exists before this migration, so no
 * token that was issued already stops working, and `is_active` is left as it
 * was. A token is refused as soon as `revoked_at` is set: the guard and the
 * api-token-can middleware both resolve a bearer through ApiToken::findValid().
 * The row stays, so the time a token was revoked remains on record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_tokens', function (Blueprint $table) {
            $table->timestamp('revoked_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('api_tokens', function (Blueprint $table) {
            $table->dropColumn('revoked_at');
        });
    }
};
