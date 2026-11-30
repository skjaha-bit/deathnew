<?php

namespace Modules\AfterMyDay\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeathNotice extends Model
{
    protected $fillable = [
        'user_id',
        'preference',
        'obituary_media_preference',
        'symbol',
        'photo_path',
        'full_name',
        'introduction',
        'job_title',
        'home_address',
        'date_of_birth',
        'body_text',
        'alignment',
        'layout',
        'notice_image_path',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'full_name' => 'encrypted',
        'introduction' => 'encrypted',
        'job_title' => 'encrypted',
        'home_address' => 'encrypted',
        'body_text' => 'encrypted',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function relatives(): HasMany
    {
        return $this->hasMany(DeathNoticeRelative::class)->orderBy('sort_order');
    }
}
