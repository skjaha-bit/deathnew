<?php

namespace Modules\Property\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyType extends Model
{
    /** Picking this type asks the user to type their own property type. */
    public const OTHER_NAME = 'Other';

    public static function isOther(mixed $id): bool
    {
        return filled($id) && static::query()->whereKey($id)->value('name') === self::OTHER_NAME;
    }

    protected $fillable = [
        'name',
        'name_is',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
