<?php

namespace App\Filters\Transactions;

use App\Enums\Direction;
use App\Models\BankAccount;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows the entries added by hand. The query is joined with "own", the line of the account that was paid from or into.
 */
class EntryFilter extends ListFilter
{
    /**
     * @param  Builder<JournalEntry>  $query
     * @return Builder<JournalEntry>
     */
    public function apply(Builder $query): Builder
    {
        return $this->filterCategory($query, 'lines.ledgerAccount')
            // These have no shop or person, and moving money between banks is no entry of its own.
            ->when($this->value('merchant_id') ?? $this->value('transfers'), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($this->value('search'), fn (Builder $query, string $text) => $query->whereLike('description', $this->like($text)))
            ->when($this->value('from'), fn (Builder $query, string $date) => $query->where('entry_date', '>=', $date))
            ->when($this->value('to'), fn (Builder $query, string $date) => $query->where('entry_date', '<=', $date))
            ->when($this->value('account_id'), fn (Builder $query, mixed $id) => $query
                ->where('own_account_id', BankAccount::whereKey($id)->select('ledger_account_id')))
            ->when($this->value('tag_id'), fn (Builder $query, mixed $id) => $query->whereRelation('tags', 'tags.id', $id))
            ->when($this->value('direction'), fn (Builder $query, string $direction) => $query
                ->where($direction === Direction::Out->value ? 'own.credit' : 'own.debit', '>', 0))
            ->when($this->value('min_amount'), fn (Builder $query, mixed $amount) => $query->whereRaw('own.debit + own.credit >= ?', [(string) $amount]))
            ->when($this->value('max_amount'), fn (Builder $query, mixed $amount) => $query->whereRaw('own.debit + own.credit <= ?', [(string) $amount]));
    }
}
