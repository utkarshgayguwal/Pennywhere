<?php

namespace App\Services\Reconciliation;

use App\Models\BankTransaction;
use App\Models\DifferentPayment;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Collection;

/**
 * Remembers which entries added by hand are not which bank rows. It only stops the app from asking about that pair again.
 * No amount changes, so it is allowed in a closed month.
 */
class DifferentPayments
{
    /** @param list<int> $entryIds of the same user, one or a set that adds up to the row */
    public function remember(BankTransaction $row, array $entryIds): void
    {
        foreach ($entryIds as $entryId) {
            DifferentPayment::firstOrCreate(['journal_entry_id' => $entryId, 'bank_transaction_id' => $row->id], ['user_id' => $row->user_id]);
        }
    }

    /** @param list<int> $entryIds */
    public function forget(BankTransaction $row, array $entryIds): void
    {
        DifferentPayment::where('bank_transaction_id', $row->id)->whereIn('journal_entry_id', $entryIds)->delete();
    }

    /**
     * @param  Collection<int, JournalEntry>  $entries
     * @return array<int, list<int>> by the id of the entry, the ids of the bank rows that it is not
     */
    public function of(Collection $entries): array
    {
        return DifferentPayment::whereIn('journal_entry_id', $entries->modelKeys())
            ->get()
            ->groupBy('journal_entry_id')
            ->map(fn (Collection $answers) => $answers->pluck('bank_transaction_id')->all())
            ->all();
    }
}
