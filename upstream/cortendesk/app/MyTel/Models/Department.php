<?php

namespace App\MyTel\Models;

use App\Models\User;
use App\MyTel\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A department of an organization, optionally nested under a parent one. */
#[Fillable(['organization_id', 'parent_id', 'name', 'note'])]
class Department extends Model
{
    use BelongsToOrganization;

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
