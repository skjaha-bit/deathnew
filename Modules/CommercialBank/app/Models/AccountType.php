<?php

namespace Modules\CommercialBank\Models;

use Illuminate\Database\Eloquent\Model;

class AccountType extends Model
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
