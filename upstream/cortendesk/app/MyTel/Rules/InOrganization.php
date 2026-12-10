<?php

namespace App\MyTel\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * The value must be the id of a row of the given model that the current account can
 * see. Unlike Rule::exists() this goes through the model, so an organization-bound
 * account cannot name a row of another organization by guessing its id.
 */
final class InOrganization implements ValidationRule
{
    private function __construct(private readonly string $model) {}

    /** @param  class-string<Model>  $model */
    public static function of(string $model): self
    {
        return new self($model);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! $this->model::query()->whereKey($value)->exists()) {
            $fail(__('mytel.error_not_in_organization'));
        }
    }
}
