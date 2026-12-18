<?php

namespace Modules\UserSubscriptions\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionType extends Model
{
    protected $fillable = [
        'name',
        'name_is',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
