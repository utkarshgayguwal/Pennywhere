<?php

namespace App\Services\Transactions;

use App\Enums\AccountSubtype;
use App\Enums\CategorySource;
use App\Exceptions\ConflictException;
use App\Models\BankTransaction;
use App\Models\JournalLine;
use App\Services\Merchants\MerchantService;
use Illuminate\Support\Facades\DB;

/**
 * Files a transaction that is already in the ledger under another category. Only the category side of
 * the entry changes, so the amount, the bank side and the balance of the entry stay the same.
 */
class RecategorizeService
{
    public function __construct(private readonly MerchantService $merchants) {}

    public function change(BankTransaction $transaction, int $categoryId, bool $remember): void
    {
        DB::transaction(function () use ($transaction, $categoryId, $remember): void {
            $this->file($transaction, $categoryId, CategorySource::User);
            $this->merchants->learn($transaction, $categoryId, $remember);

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
        });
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
            throw new ConflictException('This is a transfer between your own accounts, so it has no category.');
        }

        $lines->first()->update(['ledger_account_id' => $categoryId]);
        $transaction->update(['category_source' => $source]);
    }
}
