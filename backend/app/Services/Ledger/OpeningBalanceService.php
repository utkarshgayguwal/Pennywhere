<?php

namespace App\Services\Ledger;

use App\Enums\EntrySource;
use App\Enums\SystemAccount;
use App\Models\BankAccount;
use App\Models\JournalEntry;
use Brick\Math\BigDecimal;

class OpeningBalanceService
{
    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * Makes the ledger agree with the account's opening balance, replacing any earlier opening entry.
     * Without a date there is nothing to post yet.
     */
    public function sync(BankAccount $account): void
    {
        $this->remove($account);

        $balance = BigDecimal::of($account->opening_balance);

        if ($account->opening_date === null || $balance->isZero()) {
            return;
        }

        $user = $account->user;
        $bank = $account->ledgerAccount;
        $equity = $user->ledgerAccounts()->system(SystemAccount::OpeningBalances)->firstOrFail();

        $this->ledger->move(
            $user,
            $account->opening_date->toDateString(),
            "Opening balance of {$account->nickname}",
            EntrySource::OpeningBalance,
            to: $balance->isPositive() ? $bank : $equity,
            from: $balance->isPositive() ? $equity : $bank,
            amount: $balance->abs(),
        );
    }

    public function remove(BankAccount $account): void
    {
        JournalEntry::where('user_id', $account->user_id)
            ->where('source', EntrySource::OpeningBalance)
            ->whereRelation('lines', 'ledger_account_id', $account->ledger_account_id)
            ->delete();
    }
}
