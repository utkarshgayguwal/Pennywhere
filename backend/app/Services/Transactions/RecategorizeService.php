<?php

namespace App\Services\Transactions;

use App\Enums\AccountSubtype;
use App\Enums\AuditAction;
use App\Enums\CategorySource;
use App\Exceptions\ConflictException;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\MonthLock;
use App\Services\Merchants\MerchantService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Files a transaction that is already in the ledger under another category. Only the category side of
 * the entry changes, so the amount, the bank side and the balance of the entry stay the same.
 */
class RecategorizeService
{
    public function __construct(private readonly MerchantService $merchants, private readonly MonthLock $lock) {}

    /**
     * Files many transactions at once: all of them, or none. Nothing is remembered for later payments.
     *
     * @param  list<int>  $ids
     */
    public function changeMany(User $user, array $ids, int $categoryId): int
    {
        return DB::transaction(function () use ($user, $ids, $categoryId): int {
            $transactions = BankTransaction::where('user_id', $user->id)
                ->whereNotNull('journal_entry_id')
                ->with('bankAccount')
                ->findOrFail($ids);

            // Asked for all of them first, so that the message names every closed month.
            $this->lock->ensureOpen($user->id, $this->entryDates($transactions->pluck('journal_entry_id')->all()));

            foreach ($transactions as $transaction) {
                $this->fileWithRefunds($transaction, $categoryId);
            }

            return $transactions->count();
        });
    }

    public function change(BankTransaction $transaction, int $categoryId, bool $remember): void
    {
        DB::transaction(function () use ($transaction, $categoryId, $remember): void {
            $this->fileWithRefunds($transaction, $categoryId);
            $this->merchants->learn($transaction, $categoryId, $remember);
        });
    }

    /**
     * @param  list<int>  $entryIds
     * @return list<CarbonInterface>
     */
    private function entryDates(array $entryIds): array
    {
        return JournalEntry::whereKey($entryIds)->distinct()->pluck('entry_date')->all();
    }

    private function fileWithRefunds(BankTransaction $transaction, int $categoryId): void
    {
        $this->file($transaction, $categoryId, CategorySource::User);

        // A refund cancels this spending, so it moves along.
        $refunds = $transaction->upi_number === null ? [] : BankTransaction::oppositeUpiPayment(
            $transaction->user_id, $transaction->upi_number, $transaction->amount, $transaction->direction,
        )
            ->where('bank_account_id', $transaction->bank_account_id)
            ->where('category_source', CategorySource::Refund)
            ->whereNotNull('journal_entry_id')
            ->get();

        foreach ($refunds as $refund) {
            $this->file($refund, $categoryId, CategorySource::Refund);
        }
    }

    private function file(BankTransaction $transaction, int $categoryId, CategorySource $source): void
    {
        $lines = JournalLine::with('ledgerAccount')
            ->where('journal_entry_id', $transaction->journal_entry_id)
            ->where('ledger_account_id', '!=', $transaction->bankAccount->ledger_account_id)
            ->lockForUpdate()
            ->get();

        if ($lines->count() !== 1) {
            throw new ConflictException('This transaction is split, so it has more than one category.');
        }

        if ($lines->first()->ledgerAccount->subtype === AccountSubtype::Bank) {
            throw new ConflictException('This is a transfer between your own accounts, so it has no category. Choose “Not a transfer” first.');
        }

        $line = $lines->first();
        $dates = $this->entryDates([$transaction->journal_entry_id]);
        $this->lock->ensureOpen($transaction->user_id, $dates);

        if ($line->ledger_account_id !== $categoryId) {
            $this->lock->record($transaction->user_id, $dates, AuditAction::CategoryChanged, $transaction, [
                'from' => $line->ledgerAccount->name,
                'to' => LedgerAccount::whereKey($categoryId)->value('name'),
            ]);
        }

        $line->update(['ledger_account_id' => $categoryId]);
        $transaction->update(['category_source' => $source]);
    }
}
