<?php

namespace App\MyTel\Rules;

use App\Support\PasswordRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The password policy of ADR-007, judged by the one implementation every form
 * uses (App\Support\PasswordRules); this rule only names the message. The
 * minimum length follows the configuration, and the optional breach lookup of
 * the security settings applies here too.
 */
final class StrongPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! PasswordRules::passes(is_string($value) ? $value : '')) {
            $fail(__('mytel.error_password_policy'));
        }
    }
}
