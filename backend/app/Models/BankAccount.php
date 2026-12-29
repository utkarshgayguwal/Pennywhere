<?php

namespace App\Models;

use App\Enums\ImportStatus;
use Database\Factories\BankAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['bank_id', 'ledger_account_id', 'nickname', 'account_number', 'opening_balance', 'opening_date'])]
#[Hidden(['account_number'])]
class BankAccount extends Model
{
    /** @use HasFactory<BankAccountFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $account): void {
            $account->last_four = $account->account_number === null ? null : substr($account->account_number, -4);
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'opening_balance' => 'decimal:2',
            'opening_date' => 'date:Y-m-d',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Bank, $this> */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    /** @return HasMany<StatementImport, $this> */
    public function imports(): HasMany
    {
        return $this->hasMany(StatementImport::class);
    }

    /** @return HasMany<BankTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    /** @return HasMany<UpiId, $this> */
    public function upiIds(): HasMany
    {
        return $this->hasMany(UpiId::class);
    }

    public function hasConfirmedImports(): bool
    {
        return $this->imports()->where('status', ImportStatus::Confirmed)->exists();
    }
}
