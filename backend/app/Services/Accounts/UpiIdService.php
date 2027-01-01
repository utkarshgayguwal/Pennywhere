<?php

namespace App\Services\Accounts;

use App\Enums\AccountSubtype;
use App\Enums\CategorySource;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\UpiId;
use App\Services\Imports\PreviewCategorizer;
use App\Services\Transactions\TransferService;
use Illuminate\Support\Facades\DB;

/**
 * The user's own UPI IDs. A new one changes statements that wait for review. Payments that are in the ledger already
 * change only when the user asks for it.
 */
class UpiIdService
{
    public function __construct(
        private readonly OwnUpiIds $own,
        private readonly PreviewCategorizer $previews,
        private readonly TransferService $transfers,
    ) {}

    /** @return array{upi_ids: list<array{id: int, upi_id: string}>, earlier_payments: int} */
    public function show(BankAccount $account): array
    {
        return [
            'upi_ids' => $account->upiIds()->orderBy('id')->get()->map(fn (UpiId $id) => ['id' => $id->id, 'upi_id' => $id->upi_id])->all(),
            'earlier_payments' => count($this->earlierPayments($account)),
        ];
    }

    public function add(BankAccount $account, string $upiId): void
    {
        DB::transaction(function () use ($account, $upiId): void {
            $account->upiIds()->create(['user_id' => $account->user_id, 'upi_id' => $upiId]);
            $this->previews->refresh($account->user_id);
        });
    }

    public function remove(UpiId $upiId): void
    {
        DB::transaction(function () use ($upiId): void {
            $upiId->delete();
            $this->previews->refresh($upiId->user_id);
        });
    }

    /** Files every payment between another account and this one's UPI IDs as a transfer: all of them, or none. */
    public function markEarlier(BankAccount $account): int
    {
        return DB::transaction(function () use ($account): int {
            $payments = $this->earlierPayments($account);

            foreach ($payments as $payment) {
                $this->transfers->mark($payment, $account);
            }

            return count($payments);
        });
    }

    /** @return list<BankTransaction> in the ledger, but not as a transfer */
    private function earlierPayments(BankAccount $account): array
    {
        $ids = $this->own->of($account->user_id);

        if (! $ids->contains('bank_account_id', $account->id)) {
            return [];
        }

        $found = [];
        $payments = BankTransaction::query()
            ->where('user_id', $account->user_id)
            ->where('bank_account_id', '!=', $account->id)
            ->whereNotNull('journal_entry_id')
            ->whereNot('category_source', CategorySource::Refund)
            ->whereDoesntHave('groupedEntries')
            ->with('bankAccount.bank', 'journalEntry.lines.ledgerAccount');

        foreach ($payments->lazyById() as $payment) {
            if ($this->own->otherAccount($ids, $payment->bankAccount, $payment->narration)?->id === $account->id
                && ! $payment->isSplit()
                && $payment->currentCategory()->subtype !== AccountSubtype::Bank
                // A payment that came back never reached the other account.
                && $payment->refunds()->isEmpty()) {
                $found[] = $payment;
            }
        }

        return $found;
    }
}
