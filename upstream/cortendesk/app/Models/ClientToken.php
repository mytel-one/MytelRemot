<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Bearer token issued to a RustDesk client by POST /api/login. Only the
 * sha256 of a token is stored: the plaintext exists in memory on the model
 * that issued it, for the single response that hands it to the client, and
 * nowhere else. A token presented later is looked up by its hash.
 */
#[Fillable(['user_id', 'token', 'token_hash', 'device_id', 'device_uuid', 'device_os', 'device_name', 'client_type', 'expires_at', 'last_used_at'])]
#[Hidden(['token_hash'])]
class ClientToken extends Model
{
    /** Client tokens live this long without use before expiring. */
    public const LIFETIME_DAYS = 30;

    /**
     * The plaintext of the token this instance issued or was handed. Never
     * serialized, never written to the database.
     */
    private ?string $plainText = null;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function issue(User $user, array $deviceInfo = []): self
    {
        $plain = Str::random(48);

        $token = static::create([
            'user_id' => $user->id,
            'token_hash' => self::hash($plain),
            'device_id' => $deviceInfo['id'] ?? null,
            'device_uuid' => $deviceInfo['uuid'] ?? null,
            'device_os' => $deviceInfo['os'] ?? null,
            'device_name' => $deviceInfo['name'] ?? null,
            'client_type' => $deviceInfo['type'] ?? null,
            'expires_at' => now()->addDays(self::LIFETIME_DAYS),
        ]);

        $token->plainText = $plain;

        return $token;
    }

    /** Resolve a bearer token presented by a client to a valid one, or null. */
    public static function findValid(string $plain): ?self
    {
        if ($plain === '') {
            return null;
        }

        $token = static::query()->where('token_hash', self::hash($plain))->first();

        return $token && $token->isValid() ? $token : null;
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** The plaintext of a token this instance issued; null for anything loaded from the database. */
    public function plainText(): ?string
    {
        return $this->plainText;
    }

    /**
     * `token` keeps reading the plaintext on the instance that issued it.
     * On anything loaded from the database there is none to read.
     */
    public function getAttribute($key)
    {
        if ($key === 'token') {
            return $this->plainText ?? parent::getAttribute($key);
        }

        return parent::getAttribute($key);
    }

    /**
     * Handing the model a plaintext `token` stores its hash instead: the
     * column itself never receives a value again.
     */
    public function setAttribute($key, $value)
    {
        if ($key === 'token') {
            if (! is_string($value) || $value === '') {
                return $this;
            }

            $this->plainText = $value;
            $key = 'token_hash';
            $value = self::hash($value);
        }

        return parent::setAttribute($key, $value);
    }

    public function isValid(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
