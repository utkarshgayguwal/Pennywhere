<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An entry the user had added by hand, that turned out to be one part of a bank payment. It is out of the ledger, because
 * the bank row counts instead, and is kept as it was so that it can go back.
 */
#[Fillable(['user_id', 'bank_transaction_id', 'own_account_id', 'ledger_account_id', 'entry_date', 'description', 'amount'])]
class GroupedEntry extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['entry_date' => 'date:Y-m-d', 'amount' => 'decimal:2'];
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function ownAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'own_account_id');
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }
}
