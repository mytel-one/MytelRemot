<?php

namespace App\MyTel\Support;

use App\MyTel\Tenancy\OrganizationRegistry;
use Illuminate\Validation\ValidationException;

/** Refuses work for an organization that is disabled or no longer exists. */
final class OrganizationGate
{
    public static function assertActive(int $organizationId): void
    {
        if (! OrganizationRegistry::current()->isActive($organizationId)) {
            throw ValidationException::withMessages([
                'organization' => __('mytel.error_organization_disabled'),
            ]);
        }
    }
}
