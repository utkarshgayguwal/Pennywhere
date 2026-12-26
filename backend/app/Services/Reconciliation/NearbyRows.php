<?php

namespace App\Services\Reconciliation;

use App\Enums\AccountSubtype;
use App\Enums\EntrySource;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Which bank rows can be about an entry added by hand, going by day, direction and account. The amount is for the caller to compare.
 */
class NearbyRows
{
    /** People write a payment down on the day itself, and a bank can take a week to show it. */
    public const int MAX_DAYS = 7;

    /** An entry can name the wrong account, such as cash for a UPI payment. Equal amounts elsewhere are often chance, so only a day. */
    private const int MAX_DAYS_ELSEWHERE = 1;

    /**
     * Rows that belong to no entry of the user yet.
     *
     * @param  Collection<int, JournalEntry>  $entries  of one user
     * @param  callable(Builder<BankTransaction>): mixed  $amounts  limits the rows by their amount
     * @return Collection<int, BankTransaction>
     */
    public function around(Collection $entries, callable $amounts): Collection
    {
        return BankTransaction::with('bankAccount', 'merchant', 'journalEntry.lines.ledgerAccount')
            ->whereIn('user_id', $entries->pluck('user_id')->unique())
            ->tap($amounts)
            ->where(function (Builder $query) use ($entries): void {
                foreach ($entries->pluck('entry_date')->unique(fn (CarbonInterface $day) => $day->toDateString()) as $day) {
                    $query->orWhereBetween('transaction_date', [$day->copy()->subDays(self::MAX_DAYS)->toDateString(), $day->copy()->addDays(self::MAX_DAYS)->toDateString()]);
                }
            })
            ->whereRelation('journalEntry', 'source', EntrySource::Import)
            ->whereDoesntHave('groupedEntries')
            ->orderBy('id')
            ->get()
            // Not a transfer between own accounts.
            ->filter(fn (BankTransaction $row) => $row->currentCategory()->subtype !== AccountSubtype::Bank)
            ->values();
    }

    public function fits(JournalEntry $entry, BankTransaction $row): bool
    {
        return $row->user_id === $entry->user_id
            && $row->direction === $entry->direction()
            && $this->days($entry, $row) <= ($this->isSameAccount($entry, $row) ? self::MAX_DAYS : self::MAX_DAYS_ELSEWHERE)
            // Taking cash from a machine is not the same as spending it.
            && $row->currentCategory()->id !== $entry->own_account_id;
    }

    public function isSameAccount(JournalEntry $entry, BankTransaction $row): bool
    {
        return $row->bankAccount->ledger_account_id === $entry->own_account_id;
    }

    public function days(JournalEntry $entry, BankTransaction $row): float
    {
        return abs($entry->entry_date->diffInDays($row->transaction_date));
    }
}
