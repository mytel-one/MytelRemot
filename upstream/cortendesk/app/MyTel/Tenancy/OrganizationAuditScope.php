<?php

namespace App\MyTel\Tenancy;

use App\Models\AlarmLog;
use App\Models\AuditConnection;
use App\Models\AuditFileTransfer;
use App\Models\ConsoleAudit;
use App\Models\LoginLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * The installation-wide log tables carry no organization column; they name a device or an
 * account instead. These scopes give them the organization of that device or account, so
 * the log screens and the audit endpoints of the admin API answer an organization-bound
 * account with its own history and nothing else.
 *
 * Registered whenever a tenant-owned model boots. That is always before an actor can be
 * at hand: an actor is a User row, and loading one boots the tenant models. The registry
 * of global scopes lives only as long as the application, which clears it each time one
 * boots and boots every model again, so this must not be done once per process. The scope
 * sits under a fixed key on each model, which makes a repeated registration harmless.
 * The scopes themselves do nothing until an actor is bound.
 */
final class OrganizationAuditScope
{
    public static function register(): void
    {
        foreach ([AuditConnection::class, AuditFileTransfer::class, AlarmLog::class] as $model) {
            $model::addGlobalScope('organization', function (Builder $query): void {
                Tenant::current()->constrainToDevices($query);
            });
        }

        foreach ([LoginLog::class, ConsoleAudit::class] as $model) {
            $model::addGlobalScope('organization', function (Builder $query): void {
                Tenant::current()->constrainToUsers($query);
            });
        }
    }
}
