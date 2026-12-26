<?php

namespace App\Models;

use App\Enums\BudgetPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The limit of a category from one month on. Older rows stay, so that past months keep the limit they had.
 */
#[Fillable(['user_id', 'ledger_account_id', 'period_type', 'amount', 'starts_on'])]
class Budget extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['period_type' => BudgetPeriod::class, 'amount' => 'decimal:2', 'starts_on' => 'date:Y-m-d'];
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }
}
