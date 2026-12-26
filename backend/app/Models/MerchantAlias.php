<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a bank prints for a merchant. One merchant can have several.
 */
#[Fillable(['user_id', 'match_type', 'pattern'])]
class MerchantAlias extends Model
{
    /** The pattern equals the payee found in the description. */
    public const string PAYEE = 'payee';

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
