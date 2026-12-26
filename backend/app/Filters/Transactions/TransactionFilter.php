<?php

namespace App\Filters\Transactions;

use App\Enums\AccountSubtype;
use App\Enums\CategoryKind;
use App\Enums\SystemAccount;
use App\Models\BankTransaction;
use App\Models\LedgerAccount;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows a list of transactions. Every filter that is left out or empty is skipped.
 */
class TransactionFilter
{
    /** @param array<string, mixed> $filters validated by ListTransactionsRequest */
    public function __construct(private readonly array $filters) {}

    /**
     * @param  Builder<BankTransaction>  $query
     * @return Builder<BankTransaction>
     */
    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->value('search'), $this->search(...))
            ->when($this->value('from'), fn (Builder $query, string $date) => $query->where('transaction_date', '>=', $date))
            ->when($this->value('to'), fn (Builder $query, string $date) => $query->where('transaction_date', '<=', $date))
            ->when($this->value('account_id'), fn (Builder $query, mixed $id) => $query->where('bank_account_id', $id))
            ->when($this->value('merchant_id'), fn (Builder $query, mixed $id) => $query->where('merchant_id', $id))
            ->when($this->value('direction'), fn (Builder $query, string $direction) => $query->where('direction', $direction))
            ->when($this->value('min_amount'), fn (Builder $query, mixed $amount) => $query->where('amount', '>=', (string) $amount))
            ->when($this->value('max_amount'), fn (Builder $query, mixed $amount) => $query->where('amount', '<=', (string) $amount))
            ->when($this->value('category_id'), fn (Builder $query, mixed $id) => $this->filedUnder($query, fn (Builder $account) => $account
                ->where(fn (Builder $account) => $account->whereKey($id)->orWhere('parent_id', $id))))
            ->when($this->value('kind'), fn (Builder $query, string $kind) => $this->filedUnder($query, fn (Builder $account) => $account
                ->ofKind(CategoryKind::from($kind))))
            // Only a transfer has a bank account on both sides of its entry.
            ->when($this->value('transfers'), fn (Builder $query) => $query->whereHas('journalEntry', fn (Builder $entry) => $entry
                ->whereHas('lines', fn (Builder $line) => $line->whereRelation('ledgerAccount', 'subtype', AccountSubtype::Bank), '>=', 2)))
            ->when($this->value('needs_review'), fn (Builder $query) => $this->filedUnder($query, fn (Builder $account) => $account
                ->whereIn('code', [SystemAccount::Uncategorized, SystemAccount::UncategorizedIncome])));
    }

    private function value(string $name): mixed
    {
        $value = $this->filters[$name] ?? null;

        return $value === '' ? null : $value;
    }

    /** @param Builder<BankTransaction> $query */
    private function search(Builder $query, string $text): void
    {
        $like = '%'.addcslashes($text, '%_\\').'%';

        $query->where(fn (Builder $query) => $query
            ->whereLike('narration', $like)
            ->orWhereHas('merchant', fn (Builder $query) => $query->whereLike('name', $like)));
    }

    /**
     * The ledger, not the preview choice, says where a transaction is filed.
     *
     * @param  Builder<BankTransaction>  $query
     * @param  callable(Builder<LedgerAccount>): mixed  $account
     */
    private function filedUnder(Builder $query, callable $account): void
    {
        $query->whereHas('journalEntry.lines.ledgerAccount', $account);
    }
}
