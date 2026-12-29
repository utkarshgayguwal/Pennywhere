<?php

namespace App\Services\Imports;

use App\Enums\AuditAction;
use App\Enums\CategorySource;
use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Enums\ImportStatus;
use App\Enums\SystemAccount;
use App\Exceptions\ConflictException;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\StatementImport;
use App\Models\UpiId;
use App\Services\Accounts\OwnUpiIds;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\MonthLock;
use App\Services\Ledger\OpeningBalanceService;
use App\Services\Recurring\RecurringService;
use App\Services\Transactions\TransferService;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Puts a reviewed statement into the ledger: all of its rows, or none.
 */
class ImportPostingService
{
    public function __construct(
        private readonly LedgerService $ledger,
        private readonly OpeningBalanceService $openingBalances,
        private readonly RecurringService $recurring,
        private readonly MonthLock $lock,
        private readonly TransferService $transfers,
        private readonly OwnUpiIds $own,
    ) {}

    public function confirm(StatementImport $import): StatementImport
    {
        return DB::transaction(function () use ($import): StatementImport {
            $import = StatementImport::with('bankAccount.ledgerAccount', 'bankAccount.user', 'bankAccount.bank')->lockForUpdate()->findOrFail($import->id);

            if ($import->status !== ImportStatus::Ready) {
                throw new ConflictException('This statement is no longer waiting for review.');
            }

            if ($import->balance_breaks !== []) {
                throw new ConflictException('The balances in this statement don’t add up, so a row may be missing. It can’t be added to your ledger.');
            }

            $dates = $import->transactions()->distinct()->pluck('transaction_date')->all();
            $this->lock->ensureOpen($import->user_id, $dates);
            $this->setOpeningBalance($import);

            $ownIds = $this->own->of($import->user_id);

            foreach ($import->transactions()->with('ledgerAccount')->orderBy('id')->get() as $transaction) {
                $this->post($import->bankAccount, $transaction, $ownIds);
            }

            // Transfers marked before this statement came may have found their row in it.
            $this->openingBalances->adjust($import->bankAccount);

            $import->update(['status' => ImportStatus::Confirmed]);
            $this->lock->record($import->user_id, $dates, AuditAction::StatementAdded, $import, ['account' => $import->bankAccount->nickname]);
            $this->recurring->refresh($import->bankAccount->user);

            return $import;
        });
    }

    /** The earliest statement decides what the account started with. The bank's figure wins over a typed one. */
    private function setOpeningBalance(StatementImport $import): void
    {
        if (! $import->isEarliest()) {
            return;
        }

        $import->bankAccount->update([
            'opening_balance' => $import->opening_balance,
            'opening_date' => $import->period_start,
        ]);
        $this->openingBalances->sync($import->bankAccount);
    }

    /** @param Collection<int, UpiId> $ownIds */
    private function post(BankAccount $account, BankTransaction $transaction, Collection $ownIds): void
    {
        if ($transaction->category_source !== CategorySource::User && ($this->joinMarked($account, $transaction) || $this->joinTransfer($account, $transaction))) {
            return;
        }

        $refunded = $transaction->category_source === CategorySource::Refund ? $this->refundedPayment($transaction) : null;
        $category = $this->category($account, $transaction, $refunded);
        $bank = $account->ledgerAccount;
        $isOut = $transaction->direction === Direction::Out;

        $entry = $this->ledger->move(
            $account->user,
            $transaction->transaction_date->toDateString(),
            $transaction->narration,
            EntrySource::Import,
            to: $isOut ? $category : $bank,
            from: $isOut ? $bank : $category,
            amount: BigDecimal::of($transaction->amount),
        );

        if ($refunded?->isSplit()) {
            $this->ledger->divide($entry, $bank->id, $refunded->parts()
                ->mapWithKeys(fn (JournalLine $part) => [$part->ledger_account_id => BigDecimal::of($part->amount())])
                ->all());
        }

        if ($refunded !== null) {
            $entry->takeTagsOf($refunded->journalEntry);
        }

        $transaction->update(['journal_entry_id' => $entry->id]);

        $other = $transaction->category_source === CategorySource::Transfer
            ? $this->own->otherAccount($ownIds, $account, $transaction->narration)
            : null;

        if ($other !== null) {
            $this->transfers->mark($transaction->setRelation('bankAccount', $account), $other);
        }
    }

    /** The user already filed the other side of this payment as a transfer with this account. */
    private function joinMarked(BankAccount $account, BankTransaction $transaction): bool
    {
        $marked = $this->transfers->awaiting(
            $account, $transaction->direction, $transaction->amount, $transaction->transaction_date->toDateString(), $transaction->upi_number,
        );

        if ($marked === null) {
            return false;
        }

        $transaction->update([
            'journal_entry_id' => $marked->journal_entry_id,
            'ledger_account_id' => $marked->bankAccount->ledger_account_id,
            'category_source' => CategorySource::Transfer,
        ]);

        return true;
    }

    /**
     * When the other account of a transfer is already in the ledger, both bank lines share its entry:
     * the category it was filed under is replaced by this account.
     */
    private function joinTransfer(BankAccount $account, BankTransaction $transaction): bool
    {
        if ($transaction->upi_number === null) {
            return false;
        }

        $otherSide = $this->oppositePayment($transaction)
            ->where('bank_account_id', '!=', $account->id)
            ->whereNotNull('journal_entry_id')
            ->whereDoesntHave('groupedEntries')
            ->with('bankAccount', 'journalEntry')
            ->first();

        $lines = $otherSide === null
            ? collect()
            : JournalLine::with('ledgerAccount')
                ->where('journal_entry_id', $otherSide->journal_entry_id)
                ->where('ledger_account_id', '!=', $otherSide->bankAccount->ledger_account_id)
                ->get();

        // More lines mean the user split it. A bank account there means it is already paired.
        if ($lines->count() !== 1 || BankAccount::where('ledger_account_id', $lines->first()->ledger_account_id)->exists()) {
            return false;
        }

        $dates = JournalEntry::whereKey($otherSide->journal_entry_id)->pluck('entry_date')->all();
        $this->lock->ensureOpen($account->user_id, $dates);
        $this->lock->record($account->user_id, $dates, AuditAction::CategoryChanged, $otherSide, [
            'from' => $lines->first()->ledgerAccount->name,
            'to' => $account->nickname,
        ]);

        $lines->first()->update(['ledger_account_id' => $account->ledger_account_id]);
        $otherSide->journalEntry->becomeTransfer();
        $transaction->update([
            'journal_entry_id' => $otherSide->journal_entry_id,
            'ledger_account_id' => $otherSide->bankAccount->ledger_account_id,
            'category_source' => CategorySource::Transfer,
        ]);

        return true;
    }

    private function category(BankAccount $account, BankTransaction $transaction, ?BankTransaction $refunded): LedgerAccount
    {
        return match ($transaction->category_source) {
            CategorySource::Refund => $refunded?->currentCategory() ?? $transaction->ledgerAccount,
            // Its other side is gone or already paired, so it is an ordinary row again, unless a UPI ID says otherwise.
            CategorySource::Transfer => $this->uncategorized($account, $transaction->direction),
            default => $transaction->ledgerAccount,
        };
    }

    /** A refund cancels the original spending, in whatever categories that is now. */
    private function refundedPayment(BankTransaction $transaction): ?BankTransaction
    {
        return $this->oppositePayment($transaction)
            ->where('bank_account_id', $transaction->bank_account_id)
            ->whereNotNull('journal_entry_id')
            ->with('bankAccount', 'journalEntry.lines.ledgerAccount', 'ledgerAccount')
            ->first();
    }

    private function uncategorized(BankAccount $account, Direction $direction): LedgerAccount
    {
        return $account->user->ledgerAccounts()->system(SystemAccount::uncategorized($direction))->firstOrFail();
    }

    /** @return Builder<BankTransaction> */
    private function oppositePayment(BankTransaction $transaction): Builder
    {
        return BankTransaction::oppositeUpiPayment(
            $transaction->user_id, $transaction->upi_number, $transaction->amount, $transaction->direction,
        );
    }
}
