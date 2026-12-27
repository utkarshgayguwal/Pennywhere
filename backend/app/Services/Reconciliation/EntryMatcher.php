<?php

namespace App\Services\Reconciliation;

use App\Enums\AuditAction;
use App\Enums\CategorySource;
use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Exceptions\ConflictException;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\StatementImport;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\MonthLock;
use App\Services\Ledger\OpeningBalanceService;
use App\Services\Transactions\RecategorizeService;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds the bank row of a payment the user had already added by hand, so that it does not count twice. An entry added
 * by hand has no reference number to be sure of, so the app only suggests and the user decides.
 */
class EntryMatcher
{
    public function __construct(
        private readonly NearbyRows $nearby,
        private readonly DifferentPayments $different,
        private readonly LedgerService $ledger,
        private readonly RecategorizeService $categories,
        private readonly OpeningBalanceService $openingBalances,
        private readonly MonthLock $lock,
    ) {}

    /**
     * Bank rows to ask the user about: those that can be the same payment, without the ones the user said are different.
     *
     * @param  Collection<int, JournalEntry>  $entries  added by hand, with their lines and bank rows
     * @return array<int, Collection<int, BankTransaction>> by the id of the entry, the nearest day first
     */
    public function lookAlikes(Collection $entries): array
    {
        $different = $this->different->of($entries);

        return collect($this->candidates($entries))
            ->map(fn (Collection $rows, int $entryId) => $rows->whereNotIn('id', $different[$entryId] ?? [])->values())
            ->all();
    }

    /**
     * Bank rows that can be the same payment: same amount and direction, at most a week apart, or a day in another account.
     *
     * @param  Collection<int, JournalEntry>  $entries  added by hand, with their lines and bank rows
     * @return array<int, Collection<int, BankTransaction>> by the id of the entry, the nearest day first
     */
    private function candidates(Collection $entries): array
    {
        $open = $entries->filter(fn (JournalEntry $entry) => $entry->bankTransactions->isEmpty());

        if ($open->isEmpty()) {
            return [];
        }

        $rows = $this->nearby->around($open, fn (Builder $query) => $query->whereIn('amount', $open->map(fn (JournalEntry $entry) => $entry->amount())->unique()));

        return $open->mapWithKeys(fn (JournalEntry $entry) => [$entry->id => $rows
            ->filter(fn (BankTransaction $row) => $row->amount === $entry->amount() && ! $row->isSplit() && $this->nearby->fits($entry, $row))
            ->sortBy(fn (BankTransaction $row) => [$this->nearby->isSameAccount($entry, $row) ? 0 : 1, $this->nearby->days($entry, $row)])
            ->values(),
        ])->all();
    }

    /** @return list<int> the ids of entries added by hand that look like a row of this statement */
    public function idsIn(StatementImport $import): array
    {
        $entries = JournalEntry::with('lines', 'bankTransactions')
            ->where('user_id', $import->user_id)
            ->where('source', EntrySource::Manual)
            ->whereDoesntHave('bankTransactions')
            ->get();

        return collect($this->lookAlikes($entries))
            ->filter(fn (Collection $rows) => $rows->contains('statement_import_id', $import->id))
            ->keys()
            ->all();
    }

    /** Makes the two one entry: with the user's words and category, and the day and account of the bank. */
    public function match(JournalEntry $entry, int $rowId): void
    {
        DB::transaction(function () use ($entry, $rowId): void {
            $entry = $this->lockedEntry($entry);
            $row = ($this->candidates(new Collection([$entry]))[$entry->id] ?? new Collection)->firstWhere('id', $rowId);

            if ($row === null) {
                throw new ConflictException('This row can’t be the same payment any more. Load the page again.');
            }

            $dates = [$entry->entry_date, $row->journalEntry->entry_date];
            $this->lock->ensureOpen($entry->user_id, $dates);

            // Refunds of the payment move along, and the shop is remembered, as with any chosen category.
            $this->categories->change($row, $entry->categoryLine()->ledger_account_id, false);
            $old = $row->journalEntry;
            $row->update(['journal_entry_id' => $entry->id]);
            $entry->takeTagsOf($old);
            $old->delete();

            $accounts = [$entry->own_account_id, $row->bankAccount->ledger_account_id];
            $entry->ownLine()->update(['ledger_account_id' => $row->bankAccount->ledger_account_id]);
            $entry->update(['entry_date' => $row->transaction_date, 'own_account_id' => $row->bankAccount->ledger_account_id]);
            BankAccount::with('ledgerAccount', 'user')->whereIn('ledger_account_id', $accounts)->get()->each($this->openingBalances->adjust(...));
            $this->record(AuditAction::EntryMatched, $entry, $dates);
        });
    }

    /** Makes them two payments again, both in the category and with the tags that they have now. */
    public function unmatch(JournalEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $entry = $this->lockedEntry($entry);
            $row = $entry->bankTransactions->first() ?? throw new ConflictException('This entry belongs to no row of a statement.');
            $this->lock->ensureOpen($entry->user_id, [$entry->entry_date, $row->transaction_date]);

            if ($entry->lines->count() > 2) {
                throw new ConflictException('This payment is split. Put it under one category first.');
            }

            $bank = $entry->ownAccount;
            $category = $entry->categoryLine()->ledgerAccount;
            $isOut = $row->direction === Direction::Out;
            $own = $this->ledger->move(
                $entry->user,
                $row->transaction_date->toDateString(),
                $row->narration,
                EntrySource::Import,
                to: $isOut ? $category : $bank,
                from: $isOut ? $bank : $category,
                amount: BigDecimal::of($row->amount),
            );

            $own->takeTagsOf($entry);
            $row->update(['journal_entry_id' => $own->id, 'category_source' => CategorySource::User]);
            $this->openingBalances->adjust(BankAccount::with('ledgerAccount', 'user')->findOrFail($row->bank_account_id));
            $this->record(AuditAction::EntryUnmatched, $entry, [$row->transaction_date]);
        });
    }

    private function lockedEntry(JournalEntry $entry): JournalEntry
    {
        return JournalEntry::with('user', 'ownAccount', 'lines.ledgerAccount', 'bankTransactions')->lockForUpdate()->findOrFail($entry->id);
    }

    /** @param list<mixed> $dates */
    private function record(AuditAction $action, JournalEntry $entry, array $dates): void
    {
        $this->lock->record($entry->user_id, $dates, $action, $entry, ['description' => $entry->description, 'amount' => $entry->amount()]);
    }
}
