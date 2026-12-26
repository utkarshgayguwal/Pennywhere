<?php

namespace App\Filters\Transactions;

use App\Enums\CategoryKind;
use App\Enums\SystemAccount;
use App\Models\LedgerAccount;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the filters for bank rows and for entries added by hand share. A filter that is left out or empty is skipped.
 */
abstract class ListFilter
{
    /** @param array<string, mixed> $filters validated by ListTransactionsRequest */
    public function __construct(private readonly array $filters) {}

    protected function value(string $name): mixed
    {
        $value = $this->filters[$name] ?? null;

        return $value === '' ? null : $value;
    }

    protected function like(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }

    /**
     * The ledger, not the preview choice, says where a transaction is filed.
     *
     * @param  string  $accounts  the relation that leads to the accounts of the entry
     */
    protected function filterCategory(Builder $query, string $accounts): Builder
    {
        /** @param callable(Builder<LedgerAccount>): mixed $account */
        $filedUnder = fn (Builder $query, callable $account) => $query->whereHas($accounts, $account);

        return $query
            ->when($this->value('category_id'), fn (Builder $query, mixed $id) => $filedUnder($query, fn (Builder $account) => $account
                ->where(fn (Builder $account) => $account->whereKey($id)->orWhere('parent_id', $id))))
            ->when($this->value('kind'), fn (Builder $query, string $kind) => $filedUnder($query, fn (Builder $account) => $account
                ->ofKind(CategoryKind::from($kind))))
            ->when($this->value('needs_review'), fn (Builder $query) => $filedUnder($query, fn (Builder $account) => $account
                ->whereIn('code', [SystemAccount::Uncategorized, SystemAccount::UncategorizedIncome])));
    }
}
