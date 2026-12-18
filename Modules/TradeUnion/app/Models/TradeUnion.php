<?php

namespace Modules\TradeUnion\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TradeUnion extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_is',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
