<?php

namespace App\Services\Transactions;

use App\Enums\AccountSubtype;
use App\Enums\AuditAction;
use App\Enums\CategorySource;
use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Enums\SystemAccount;
use App\Exceptions\ConflictException;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\MonthLock;
use App\Services\Ledger\OpeningBalanceService;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Money between two accounts of the same user, for payments the app can't pair by their UPI number. It is one
 * ledger entry that both bank rows share, also when the row of the other bank is imported much later.
 */
class TransferService
{
    /** NEFT over a long weekend can take this long to arrive. */
    private const int MAX_DAYS = 5;

    public function __construct(
        private readonly LedgerService $ledger,
        private readonly OpeningBalanceService $openingBalances,
        private readonly MonthLock $lock,
    ) {}

    public function mark(BankTransaction $transaction, BankAccount $other): void
    {
        DB::transaction(function () use ($transaction, $other): void {
            if ($transaction->groupedEntries()->exists()) {
                throw new ConflictException('This payment is made of entries you added. Choose “Not the same payment” first.');
            }

            $entry = $this->entryOf($transaction);
            $line = $this->categoryLine($transaction, $entry);
            $match = $this->rowIn($other, $transaction);
            $dates = [$entry->entry_date, ...($match === null ? [] : [$match->journalEntry->entry_date])];
            $this->lock->ensureOpen($transaction->user_id, $dates);

            $this->recordChange($transaction, $entry, $line->ledgerAccount->name, $other->nickname);
            $line->update(['ledger_account_id' => $other->ledger_account_id]);
            $entry->becomeTransfer();
            $filed = ['category_source' => CategorySource::Transfer, 'recurring_item_id' => null];
            $transaction->update($filed);

            if ($match !== null) {
                $old = $match->journalEntry;
                $this->recordChange($match, $old, $match->currentCategory()->name, $transaction->bankAccount->nickname);
                $match->update([...$filed, 'journal_entry_id' => $entry->id]);
                $entry->takeTagsOf($old);
                $old->delete();
            }

            $this->openingBalances->adjust($other);
        });
    }

    /** Makes each bank row an entry of its own again, without a category. */
    public function unmark(BankTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction): void {
            $entry = $this->entryOf($transaction);

            if ($transaction->load('journalEntry.lines.ledgerAccount', 'bankAccount')->currentCategory()->subtype !== AccountSubtype::Bank) {
                throw new ConflictException('This is not a transfer.');
            }

            $rows = $entry->bankTransactions;
            // The entry stays with the row that has its date, so that the other one can get the date its own bank printed.
            $keeper = $rows->first(fn (BankTransaction $row) => $row->transaction_date->equalTo($entry->entry_date)) ?? $rows->firstOrFail();
            $this->lock->ensureOpen($transaction->user_id, [$entry->entry_date, ...$rows->pluck('transaction_date')]);

            foreach ($rows as $row) {
                $category = LedgerAccount::where('user_id', $row->user_id)->system(SystemAccount::uncategorized($row->direction))->firstOrFail();
                $otherLine = $entry->lines->firstOrFail(fn (JournalLine $line) => $line->ledger_account_id !== $row->bankAccount->ledger_account_id);
                $this->lock->record($row->user_id, [$row->transaction_date], AuditAction::CategoryChanged, $row, [
                    'from' => $otherLine->ledgerAccount->name,
                    'to' => $category->name,
                ]);

                if ($row->isNot($keeper)) {
                    $own = $this->ownEntry($row, $category);
                    $own->takeTagsOf($entry);
                    $row->journal_entry_id = $own->id;
                }

                $row->fill(['category_source' => CategorySource::None])->save();
            }

            $accounts = BankAccount::with('ledgerAccount', 'user')->whereIn('ledger_account_id', $entry->lines->pluck('ledger_account_id'))->get();
            $entry->lines->firstOrFail(fn (JournalLine $line) => $line->ledger_account_id !== $keeper->bankAccount->ledger_account_id)
                ->update(['ledger_account_id' => LedgerAccount::where('user_id', $keeper->user_id)->system(SystemAccount::uncategorized($keeper->direction))->valueOrFail('id')]);
            $accounts->each($this->openingBalances->adjust(...));
        });
    }

    /**
     * A payment the user marked as a transfer with this account, whose row in this account's statement was not seen
     * yet. The row described here is that one.
     */
    public function awaiting(BankAccount $account, Direction $direction, string $amount, string $date, ?string $upiNumber): ?BankTransaction
    {
        $ledgerId = $account->ledger_account_id;

        return $this->otherSide($account->user_id, $direction, $amount, CarbonImmutable::parse($date), $upiNumber)
            ->where('bank_account_id', '!=', $account->id)
            ->whereRelation('journalEntry.lines', 'ledger_account_id', $ledgerId)
            ->whereDoesntHave('journalEntry.bankTransactions', fn (Builder $query) => $query->where('bank_account_id', $account->id))
            ->with('bankAccount')
            ->first();
    }

    /** The same payment in the statement of the other account, if that is in the ledger and belongs to no transfer. */
    private function rowIn(BankAccount $other, BankTransaction $transaction): ?BankTransaction
    {
        return $this->otherSide($transaction->user_id, $transaction->direction, $transaction->amount, $transaction->transaction_date, $transaction->upi_number)
            ->where('bank_account_id', $other->id)
            ->whereDoesntHave('groupedEntries')
            ->with('bankAccount', 'journalEntry.lines.ledgerAccount')
            ->get()
            ->first(fn (BankTransaction $row) => $row->journalEntry->lines->count() === 2 && $row->currentCategory()->subtype !== AccountSubtype::Bank);
    }

    /** @return Builder<BankTransaction> the nearest day first */
    private function otherSide(int $userId, Direction $direction, string $amount, CarbonInterface $date, ?string $upiNumber): Builder
    {
        return BankTransaction::query()
            ->where('user_id', $userId)
            ->whereNotNull('journal_entry_id')
            ->where('amount', $amount)
            ->where('direction', $direction->opposite())
            ->whereBetween('transaction_date', [$date->copy()->subDays(self::MAX_DAYS)->toDateString(), $date->copy()->addDays(self::MAX_DAYS)->toDateString()])
            // Two different UPI numbers are two different payments.
            ->when($upiNumber, fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('upi_number')->orWhere('upi_number', $upiNumber)))
            ->orderByRaw('ABS(DATEDIFF(transaction_date, ?))', [$date->toDateString()])
            ->orderBy('id');
    }

    private function entryOf(BankTransaction $transaction): JournalEntry
    {
        return JournalEntry::with('lines.ledgerAccount', 'bankTransactions.bankAccount.user', 'bankTransactions.bankAccount.ledgerAccount')
            ->lockForUpdate()
            ->findOrFail($transaction->journal_entry_id);
    }

    private function categoryLine(BankTransaction $transaction, JournalEntry $entry): JournalLine
    {
        $lines = $entry->lines->where('ledger_account_id', '!=', $transaction->bankAccount->ledger_account_id);

        if ($lines->count() !== 1) {
            throw new ConflictException('This transaction is split, so it can’t be a transfer.');
        }

        if ($lines->first()->ledgerAccount->subtype === AccountSubtype::Bank) {
            throw new ConflictException('This is a transfer already.');
        }

        return $lines->first();
    }

    private function ownEntry(BankTransaction $row, LedgerAccount $category): JournalEntry
    {
        $bank = $row->bankAccount->ledgerAccount;
        $isOut = $row->direction === Direction::Out;

        return $this->ledger->move(
            $row->bankAccount->user,
            $row->transaction_date->toDateString(),
            $row->narration,
            EntrySource::Import,
            to: $isOut ? $category : $bank,
            from: $isOut ? $bank : $category,
            amount: BigDecimal::of($row->amount),
        );
    }

    private function recordChange(BankTransaction $row, JournalEntry $entry, string $from, string $to): void
    {
        $this->lock->record($row->user_id, [$entry->entry_date], AuditAction::CategoryChanged, $row, ['from' => $from, 'to' => $to]);
    }
}
