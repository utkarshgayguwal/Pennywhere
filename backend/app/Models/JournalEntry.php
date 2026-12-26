<?php

namespace App\Models;

use App\Enums\EntrySource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One event in the books, such as a purchase. Create it through LedgerService so that it always balances.
 */
#[Fillable(['user_id', 'entry_date', 'description', 'source'])]
class JournalEntry extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date:Y-m-d',
            'source' => EntrySource::class,
        ];
    }

    /** @return HasMany<JournalLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /** @return HasMany<BankTransaction, $this> two for a transfer between own accounts */
    public function bankTransactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }
}
