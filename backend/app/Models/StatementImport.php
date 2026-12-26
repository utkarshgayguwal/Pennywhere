<?php

namespace App\Models;

use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One uploaded statement. The PDF itself is never kept.
 */
#[Fillable([
    'user_id', 'bank_account_id', 'file_hash', 'status', 'period_start', 'period_end', 'opening_balance', 'closing_balance',
    'balance_difference', 'balance_breaks', 'new_rows', 'duplicate_rows', 'error_message',
])]
class StatementImport extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ImportStatus::class,
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
            'opening_balance' => 'decimal:2',
            'closing_balance' => 'decimal:2',
            'balance_difference' => 'decimal:2',
            'balance_breaks' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<BankAccount, $this> */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /** @return HasMany<BankTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    /**
     * Whether no statement in the ledger starts earlier, so this one sets the account's opening balance.
     */
    public function isEarliest(): bool
    {
        return ! self::where('bank_account_id', $this->bank_account_id)
            ->whereKeyNot($this->id)
            ->where('status', ImportStatus::Confirmed)
            ->where('period_start', '<=', $this->period_start)
            ->exists();
    }

    /**
     * What the account held just before this statement, as far as the ledger knows.
     */
    public function previousBalance(): ?string
    {
        return BankTransaction::where('bank_account_id', $this->bank_account_id)
            ->where('statement_import_id', '!=', $this->id)
            ->where('transaction_date', '<', $this->period_start)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->first()
            ?->balance_after;
    }
}
