<?php

namespace App\Filters\Transactions;

use App\Enums\AccountSubtype;
use App\Enums\EntrySource;
use App\Models\BankTransaction;
use App\Models\JournalLine;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows a list of bank rows.
 */
class TransactionFilter extends ListFilter
{
    /**
     * @param  Builder<BankTransaction>  $query
     * @return Builder<BankTransaction>
     */
    public function apply(Builder $query): Builder
    {
        return $this->filterCategory($query, 'journalEntry.lines.ledgerAccount')
            ->when($this->value('search'), $this->search(...))
            ->when($this->value('from'), fn (Builder $query, string $date) => $query->where('transaction_date', '>=', $date))
            ->when($this->value('to'), fn (Builder $query, string $date) => $query->where('transaction_date', '<=', $date))
            ->when($this->value('account_id'), fn (Builder $query, mixed $id) => $query->where('bank_account_id', $id))
            ->when($this->value('merchant_id'), fn (Builder $query, mixed $id) => $query->where('merchant_id', $id))
            ->when($this->value('tag_id'), fn (Builder $query, mixed $id) => $query->whereRelation('journalEntry.tags', 'tags.id', $id))
            ->when($this->value('direction'), fn (Builder $query, string $direction) => $query->where('direction', $direction))
            ->when($this->value('min_amount'), fn (Builder $query, mixed $amount) => $query->where('amount', '>=', (string) $amount))
            ->when($this->value('max_amount'), fn (Builder $query, mixed $amount) => $query->where('amount', '<=', (string) $amount))
            // Only a transfer has a bank account on both sides of its entry.
            ->when($this->value('transfers'), fn (Builder $query) => $query->whereHas('journalEntry', fn (Builder $entry) => $entry
                ->whereHas('lines', fn (Builder $line) => $line->whereRelation('ledgerAccount', 'subtype', AccountSubtype::Bank), '>=', 2)))
            ->when($this->value('by_hand'), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereRelation('journalEntry', 'source', EntrySource::Manual)
                ->orHas('groupedEntries')));
    }

    /**
     * How much of each row the filters are about: with a category, only the parts of a split payment that are filed there.
     *
     * @return Builder<JournalLine>|null null for the whole amount
     */
    public function wantedAmount(): ?Builder
    {
        return ! $this->hasCategory() ? null : JournalLine::query()
            ->whereColumn('journal_lines.journal_entry_id', 'bank_transactions.journal_entry_id')
            ->whereHas('ledgerAccount', $this->wantedAccounts(...))
            ->selectRaw('SUM(debit + credit)');
    }

    /** @param Builder<BankTransaction> $query */
    private function search(Builder $query, string $text): void
    {
        $like = $this->like($text);

        $query->where(fn (Builder $query) => $query
            ->whereLike('narration', $like)
            ->orWhereHas('journalEntry', fn (Builder $query) => $query->where('source', EntrySource::Manual)->whereLike('description', $like))
            ->orWhereHas('groupedEntries', fn (Builder $query) => $query->whereLike('description', $like))
            ->orWhereHas('merchant', fn (Builder $query) => $query->whereLike('name', $like)));
    }
}
