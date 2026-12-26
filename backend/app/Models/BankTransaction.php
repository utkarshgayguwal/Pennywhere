<?php

namespace App\Models;

use App\Enums\CategorySource;
use App\Enums\Direction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The bank's own line. Its date, narration, reference, direction, amount and balance are never edited.
 */
#[Fillable([
    'user_id', 'bank_account_id', 'transaction_date', 'post_date', 'narration', 'reference', 'upi_number', 'direction', 'amount',
    'balance_after', 'row_hash', 'source_page', 'merchant_id', 'recurring_item_id', 'ledger_account_id', 'category_source', 'journal_entry_id',
])]
class BankTransaction extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date:Y-m-d',
            'post_date' => 'date:Y-m-d',
            'direction' => Direction::class,
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'category_source' => CategorySource::class,
        ];
    }

    /** @return BelongsTo<BankAccount, $this> */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /**
     * The category chosen in the preview. After import, the journal entry is the source of truth.
     *
     * @return BelongsTo<LedgerAccount, $this>
     */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return BelongsTo<RecurringItem, $this> */
    public function recurringItem(): BelongsTo
    {
        return $this->belongsTo(RecurringItem::class);
    }

    /** @return BelongsTo<JournalEntry, $this> */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /** @return HasMany<GroupedEntry, $this> what the user had added by hand, when several of those were this one payment */
    public function groupedEntries(): HasMany
    {
        return $this->hasMany(GroupedEntry::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The same UPI payment seen from its other side: a refund in the same account, or a transfer
     * in another account of the same user.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOppositeUpiPayment(Builder $query, int $userId, string $upiNumber, string $amount, Direction $direction): void
    {
        $query->where('user_id', $userId)
            ->where('upi_number', $upiNumber)
            ->where('amount', $amount)
            ->where('direction', $direction->opposite())
            ->orderBy('id');
    }

    /** @return Collection<int, self> Rows in the ledger that gave this money back. They cancel the payment, so they follow what the user does with it. */
    public function refunds(): Collection
    {
        return $this->upi_number === null ? new Collection : self::oppositeUpiPayment($this->user_id, $this->upi_number, $this->amount, $this->direction)
            ->where('bank_account_id', $this->bank_account_id)
            ->where('category_source', CategorySource::Refund)
            ->whereNotNull('journal_entry_id')
            ->with('bankAccount')
            ->get();
    }

    /**
     * The account on the other side of this bank line: from the ledger once posted, else the preview choice.
     * Of a split payment, the first part.
     */
    public function currentCategory(): LedgerAccount
    {
        if ($this->journalEntry === null) {
            return $this->ledgerAccount;
        }

        return $this->parts()->firstOrFail()->ledgerAccount;
    }

    /** @return Collection<int, JournalLine> the other side of this bank line in the ledger: more than one when it is split */
    public function parts(): Collection
    {
        return $this->journalEntry->lines
            ->filter(fn (JournalLine $line) => $line->ledger_account_id !== $this->bankAccount->ledger_account_id)
            ->sortBy('id')
            ->values();
    }

    public function isSplit(): bool
    {
        return $this->parts()->count() > 1;
    }
}
