<?php

namespace App\MyTel\Models;

use App\MyTel\Tenancy\BelongsToOrganization;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A support team of an organization: the accounts in it and the customers it serves. */
#[Fillable(['organization_id', 'name', 'note'])]
class Team extends Model
{
    use BelongsToOrganization;

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_user')->withTimestamps();
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_team')->withTimestamps();
    }
}
