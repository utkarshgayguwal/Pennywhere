<?php

namespace App\Filters\Transactions;

use App\Enums\CategoryKind;
use App\Enums\SystemAccount;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
        return $query->when($this->hasCategory(), fn (Builder $query) => $query->whereHas($accounts, $this->wantedAccounts(...)));
    }

    protected function hasCategory(): bool
    {
        return $this->value('category_id') || $this->value('kind') || $this->value('needs_review');
    }

    /** @return Collection<int, int>|null the categories the filters ask for, or null for all */
    public function wantedAccountIds(User $user): ?Collection
    {
        return $this->hasCategory() ? LedgerAccount::where('user_id', $user->id)->tap($this->wantedAccounts(...))->pluck('id') : null;
    }

    /** @param Builder<LedgerAccount> $query */
    protected function wantedAccounts(Builder $query): void
    {
        $query
            ->when($this->value('category_id'), fn (Builder $query, mixed $id) => $query
                ->where(fn (Builder $query) => $query->whereKey($id)->orWhere('parent_id', $id)))
            ->when($this->value('kind'), fn (Builder $query, string $kind) => $query->ofKind(CategoryKind::from($kind)))
            ->when($this->value('needs_review'), fn (Builder $query) => $query
                ->whereIn('code', [SystemAccount::Uncategorized, SystemAccount::UncategorizedIncome]));
    }
}
