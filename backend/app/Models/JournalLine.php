<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One side of a journal entry. Exactly one of debit and credit is above zero.
 */
#[Fillable(['user_id', 'ledger_account_id', 'debit', 'credit'])]
class JournalLine extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['debit' => 'decimal:2', 'credit' => 'decimal:2'];
    }

    /** Whichever side it is on. */
    public function amount(): string
    {
        return $this->debit === '0.00' ? $this->credit : $this->debit;
    }

    /** @return BelongsTo<JournalEntry, $this> */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}
