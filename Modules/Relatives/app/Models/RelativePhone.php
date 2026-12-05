<?php

namespace Modules\Relatives\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Relatives\Support\PhoneFingerprint;

class RelativePhone extends Model
{
    protected $fillable = ['relative_id', 'phone_code', 'phone_number'];

    protected $casts = [
        'phone_code' => 'encrypted',
        'phone_number' => 'encrypted',
    ];

    protected $hidden = ['phone_hash'];

    /** Keep the phone blind index (used by beneficiary login) in step with the encrypted phone. */
    protected static function booted(): void
    {
        static::saving(function (RelativePhone $phone) {
            if ($phone->isDirty(['phone_code', 'phone_number'])) {
                $phone->phone_hash = PhoneFingerprint::hash($phone->phone_code, $phone->phone_number);
            }
        });
    }

    public function relative(): BelongsTo
    {
        return $this->belongsTo(Relative::class);
    }
}
