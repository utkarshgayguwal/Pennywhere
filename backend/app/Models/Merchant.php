<?php

namespace App\Models;

use App\Enums\MerchantKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shop or person, and the category the user wants for them.
 */
#[Fillable(['user_id', 'name', 'kind', 'default_ledger_account_id'])]
class Merchant extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kind' => MerchantKind::class];
    }

    /** @return HasMany<MerchantAlias, $this> */
    public function aliases(): HasMany
    {
        return $this->hasMany(MerchantAlias::class);
    }

    /** @return HasMany<BankTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function defaultCategory(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'default_ledger_account_id');
    }
}
