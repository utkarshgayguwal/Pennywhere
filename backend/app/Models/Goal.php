<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something the user saves for. It is only a plan: it moves no money and changes no ledger entry.
 */
#[Fillable(['user_id', 'ledger_account_id', 'name', 'target_amount', 'target_date', 'counts_all'])]
class Goal extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['target_amount' => 'decimal:2', 'target_date' => 'date:Y-m-d', 'counts_all' => 'boolean'];
    }

    /** @return BelongsTo<LedgerAccount, $this> where the money is kept */
    public function account(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }

    /** @return HasMany<GoalSaving, $this> oldest first */
    public function savings(): HasMany
    {
        return $this->hasMany(GoalSaving::class)->orderBy('saved_on')->orderBy('id');
    }
}
