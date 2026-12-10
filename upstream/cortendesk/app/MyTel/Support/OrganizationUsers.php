<?php

namespace App\MyTel\Support;

use App\Models\User;
use App\MyTel\Rules\StrongPassword;
use Illuminate\Validation\Rule;

/**
 * Creating an account inside an organization from the MyTel screens (a technician, a
 * customer contact, a member). The validation rules are shared by those screens; the
 * account itself is created through the User model, so the tenant hooks apply: the
 * organization must be active, its user limit must not be reached and the role must
 * be one the organization can use.
 */
final class OrganizationUsers
{
    /**
     * @param  string  $prefix  Put in front of every field name, for a form whose fields carry one.
     * @return array<string, list<mixed>>
     */
    public static function rules(string $prefix = ''): array
    {
        return collect([
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'max:255', new StrongPassword],
        ])->mapWithKeys(fn ($rules, $field) => [$prefix.$field => $rules])->all();
    }

    /** @param  array<string, mixed>  $attributes  Validated input. */
    public static function create(int $organizationId, array $attributes): User
    {
        return User::forceCreate([
            'username' => $attributes['username'],
            'name' => ($attributes['name'] ?? '') !== '' ? $attributes['name'] : null,
            'email' => ($attributes['email'] ?? '') !== '' ? $attributes['email'] : null,
            'password' => $attributes['password'],
            'role_id' => $attributes['role_id'] ?? null,
            'customer_id' => $attributes['customer_id'] ?? null,
            'department_id' => $attributes['department_id'] ?? null,
            'organization_id' => $organizationId,
            'is_active' => true,
        ]);
    }
}
