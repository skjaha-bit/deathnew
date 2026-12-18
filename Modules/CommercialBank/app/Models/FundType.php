<?php

namespace Modules\CommercialBank\Models;

use Illuminate\Database\Eloquent\Model;

class FundType extends Model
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
