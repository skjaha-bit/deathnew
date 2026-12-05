<?php

namespace Modules\Auth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Relatives\Models\Relative;

/**
 * Ties a beneficiary's access token to the parent account it acts for.
 * kennitala / phone_hash are what electronic ID verified at sign-in.
 */
class BeneficiarySession extends Model
{
    protected $fillable = [
        'oauth_access_token_id',
        'beneficiary_user_id',
        'parent_user_id',
        'relative_id',
        'kennitala',
        'phone_hash',
    ];

    protected $hidden = ['kennitala', 'phone_hash'];

    protected $casts = [
        'kennitala' => 'encrypted',
    ];

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(User::class, 'beneficiary_user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function relative(): BelongsTo
    {
        return $this->belongsTo(Relative::class);
    }
}
