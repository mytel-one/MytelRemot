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
 * Registered once per process, the first time any tenant-owned model is used. That is
 * always before an actor can be at hand: an actor is a User row, and loading one boots
 * the tenant models. The scopes themselves do nothing until an actor is bound.
 */
final class OrganizationAuditScope
{
    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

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
