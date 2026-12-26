<?php

namespace App\Services\Reconciliation;

use App\Enums\AccountSubtype;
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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds the bank row of a payment the user had already added by hand, so that it does not count twice. An entry added
 * by hand has no reference number to be sure of, so the app only suggests and the user decides.
 */
class EntryMatcher
{
    /** People write a payment down on the day itself, and a bank can take a week to show it. */
    private const int MAX_DAYS = 7;

    /** An entry can name the wrong account, such as cash for a UPI payment. Equal amounts elsewhere are often chance, so only a day. */
    private const int MAX_DAYS_ELSEWHERE = 1;

    public function __construct(
        private readonly LedgerService $ledger,
        private readonly RecategorizeService $categories,
        private readonly OpeningBalanceService $openingBalances,
        private readonly MonthLock $lock,
    ) {}

    /**
     * Bank rows that can be the same payment: same amount and direction, at most a week apart, or a day in another account.
     *
     * @param  Collection<int, JournalEntry>  $entries  added by hand, with their lines and bank rows
     * @return array<int, Collection<int, BankTransaction>> by the id of the entry, the nearest day first
     */
    public function lookAlikes(Collection $entries): array
    {
        $open = $entries->filter(fn (JournalEntry $entry) => $entry->bankTransactions->isEmpty());

        if ($open->isEmpty()) {
            return [];
        }

        $rows = BankTransaction::with('bankAccount', 'merchant', 'journalEntry.lines.ledgerAccount')
            ->whereIn('user_id', $open->pluck('user_id')->unique())
            ->whereIn('amount', $open->map(fn (JournalEntry $entry) => $entry->amount())->unique())
            ->whereBetween('transaction_date', [
                $open->min('entry_date')->copy()->subDays(self::MAX_DAYS)->toDateString(),
                $open->max('entry_date')->copy()->addDays(self::MAX_DAYS)->toDateString(),
            ])
            ->whereRelation('journalEntry', 'source', EntrySource::Import)
            ->orderBy('id')
            ->get()
            // Not a split payment, and not a transfer between own accounts.
            ->filter(fn (BankTransaction $row) => $row->journalEntry->lines->count() === 2 && $row->currentCategory()->subtype !== AccountSubtype::Bank);

        $days = fn (JournalEntry $entry, BankTransaction $row) => abs($entry->entry_date->diffInDays($row->transaction_date));

        $isSameAccount = fn (JournalEntry $entry, BankTransaction $row) => $row->bankAccount->ledger_account_id === $entry->own_account_id;

        return $open->mapWithKeys(fn (JournalEntry $entry) => [$entry->id => $rows
            ->filter(fn (BankTransaction $row) => $row->user_id === $entry->user_id
                && $row->amount === $entry->amount()
                && $row->direction === $entry->direction()
                && $days($entry, $row) <= ($isSameAccount($entry, $row) ? self::MAX_DAYS : self::MAX_DAYS_ELSEWHERE)
                // Taking cash from a machine is not the same as spending it.
                && $row->currentCategory()->id !== $entry->own_account_id)
            ->sortBy(fn (BankTransaction $row) => [$isSameAccount($entry, $row) ? 0 : 1, $days($entry, $row)])
            ->values(),
        ])->all();
    }

    /** How many entries added by hand look like a row of this statement. */
    public function countIn(StatementImport $import): int
    {
        $entries = JournalEntry::with('lines', 'bankTransactions')
            ->where('user_id', $import->user_id)
            ->where('source', EntrySource::Manual)
            ->whereDoesntHave('bankTransactions')
            ->get();

        return collect($this->lookAlikes($entries))
            ->filter(fn (Collection $rows) => $rows->contains('statement_import_id', $import->id))
            ->count();
    }

    /** Makes the two one entry: with the user's words and category, and the day and account of the bank. */
    public function match(JournalEntry $entry, int $rowId): void
    {
        DB::transaction(function () use ($entry, $rowId): void {
            $entry = $this->lockedEntry($entry);
            $row = ($this->lookAlikes(new Collection([$entry]))[$entry->id] ?? new Collection)->firstWhere('id', $rowId);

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
