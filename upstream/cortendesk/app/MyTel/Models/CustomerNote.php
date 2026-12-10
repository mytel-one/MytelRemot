<?php

namespace App\MyTel\Models;

use App\MyTel\Tenancy\BelongsToOrganization;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A note added to a customer's record; notes are appended, never edited. */
#[Fillable(['organization_id', 'customer_id', 'user_id', 'body'])]
class CustomerNote extends Model
{
    use BelongsToOrganization;

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
