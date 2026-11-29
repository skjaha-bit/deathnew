<?php

namespace Modules\AfterMyDay\Models;

use Illuminate\Database\Eloquent\Model;

class CeremonyType extends Model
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
