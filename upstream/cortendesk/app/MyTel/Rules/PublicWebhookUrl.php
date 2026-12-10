<?php

namespace App\MyTel\Rules;

use App\MyTel\Support\SsrfGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\ValidationException;

/**
 * A webhook URL that may be delivered to: well-formed, http or https, and resolving to
 * public addresses only (SsrfGuard). The reason is reported on the field itself.
 */
final class PublicWebhookUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            SsrfGuard::resolve((string) $value);
        } catch (ValidationException $exception) {
            $fail($exception->errors()['url'][0] ?? __('mytel.error_webhook_url_invalid'));
        }
    }
}
