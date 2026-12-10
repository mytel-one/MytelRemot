<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * The console's one password policy. Every place that accepts a new password
 * validates it with rules(): at least mytel.password_min_length characters,
 * with upper- and lower-case letters and a number, and — only when
 * mytel.password_breach_check is on — not found in a known data breach.
 *
 * Signing in never applies it, so a password set before the policy existed
 * keeps working. The messages come from the framework's own translations
 * (validation.password.*).
 */
final class PasswordRules
{
    /** The shortest password the console accepts, whatever mytel.password_min_length says. */
    public const MIN_LENGTH = 12;

    /**
     * Rules for a password field. `required`/`nullable` and the confirmation
     * check are left to the caller: each form names its confirmation field
     * differently.
     *
     * @return array<int, string|Password>
     */
    public static function rules(): array
    {
        $rule = Password::min(self::minLength())
            ->letters()
            ->mixedCase()
            ->numbers();

        if (self::breachCheckEnabled()) {
            $rule->uncompromised();
        }

        return ['string', $rule];
    }

    /** Does $password satisfy the policy? Used where no form is involved. */
    public static function passes(string $password): bool
    {
        return ! Validator::make(
            ['password' => $password],
            ['password' => ['required', ...self::rules()]],
        )->fails();
    }

    public static function minLength(): int
    {
        return max(self::MIN_LENGTH, (int) config('mytel.password_min_length', self::MIN_LENGTH));
    }

    public static function breachCheckEnabled(): bool
    {
        return (bool) config('mytel.password_breach_check', false);
    }
}
