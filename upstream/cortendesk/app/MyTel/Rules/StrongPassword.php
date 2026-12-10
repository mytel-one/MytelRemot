<?php

namespace App\MyTel\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The password policy of ADR-007: at least 12 characters, with upper-case letters,
 * lower-case letters and numbers. Letters and numbers of any script count, so Persian
 * words and Persian digits are judged like English ones; the mixed case is the policy's.
 */
final class StrongPassword implements ValidationRule
{
    public const MINIMUM_LENGTH = 12;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = is_string($value) ? $value : '';

        $satisfied = mb_strlen($password) >= self::MINIMUM_LENGTH
            && preg_match('/\p{Lu}/u', $password) === 1
            && preg_match('/\p{Ll}/u', $password) === 1
            && preg_match('/\p{N}/u', $password) === 1;

        if (! $satisfied) {
            $fail(__('mytel.error_password_policy'));
        }
    }
}
