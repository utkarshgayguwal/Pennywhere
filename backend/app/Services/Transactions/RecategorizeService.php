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
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\MonthLock;
use App\Services\Merchants\MerchantService;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Files a transaction that is already in the ledger under another category. Only the category side of
 * the entry changes, or is split into several categories, so the amount, the bank side and the balance of the entry stay the same.
 */
class RecategorizeService
{
    public function __construct(private readonly MerchantService $merchants, private readonly MonthLock $lock, private readonly LedgerService $ledger) {}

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
     * Divides a payment between categories, or files it under one again. Nothing is remembered for the shop, because
     * the next bill is divided differently.
     *
     * @param  array<int, BigDecimal>  $parts  category id => amount, adding up to the payment
     */
    public function split(BankTransaction $transaction, array $parts): void
    {
        DB::transaction(function () use ($transaction, $parts): void {
            $this->divide($transaction, $parts, CategorySource::User);

            foreach ($this->refundsOf($transaction) as $refund) {
                $this->divide($refund, $parts, CategorySource::Refund);
            }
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

        foreach ($this->refundsOf($transaction) as $refund) {
            $this->file($refund, $categoryId, CategorySource::Refund);
        }
    }

    /** @return Collection<int, BankTransaction> A refund cancels the spending, so it moves along. */
    private function refundsOf(BankTransaction $transaction): Collection
    {
        return $transaction->upi_number === null ? new Collection : BankTransaction::oppositeUpiPayment(
            $transaction->user_id, $transaction->upi_number, $transaction->amount, $transaction->direction,
        )
            ->where('bank_account_id', $transaction->bank_account_id)
            ->where('category_source', CategorySource::Refund)
            ->whereNotNull('journal_entry_id')
            ->with('bankAccount')
            ->get();
    }

    /** @param array<int, BigDecimal> $parts */
    private function divide(BankTransaction $transaction, array $parts, CategorySource $source): void
    {
        $old = $this->categoryLines($transaction)->pluck('ledgerAccount.name');
        $names = LedgerAccount::whereKey(array_keys($parts))->pluck('name', 'id');
        $entry = JournalEntry::findOrFail($transaction->journal_entry_id);

        $this->ledger->divide($entry, $transaction->bankAccount->ledger_account_id, $parts);
        $this->lock->record($transaction->user_id, [$entry->entry_date], count($parts) > 1 ? AuditAction::PaymentSplit : AuditAction::CategoryChanged, $transaction, [
            'from' => $old->join(', ', ' and '),
            'to' => collect(array_keys($parts))->map(fn (int $id) => $names[$id])->join(', ', ' and '),
        ]);
        $transaction->update(['category_source' => $source]);
    }

    /** @return Collection<int, JournalLine> */
    private function categoryLines(BankTransaction $transaction): Collection
    {
        $lines = JournalLine::with('ledgerAccount')
            ->where('journal_entry_id', $transaction->journal_entry_id)
            ->where('ledger_account_id', '!=', $transaction->bankAccount->ledger_account_id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($lines->contains(fn (JournalLine $line) => $line->ledgerAccount->subtype === AccountSubtype::Bank)) {
            throw new ConflictException('This is a transfer between your own accounts, so it has no category. Choose “Not a transfer” first.');
        }

        return $lines;
    }

    private function file(BankTransaction $transaction, int $categoryId, CategorySource $source): void
    {
        $lines = $this->categoryLines($transaction);

        if ($lines->count() !== 1) {
            throw new ConflictException('This payment is split, so it has more than one category. Change its split instead.');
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
