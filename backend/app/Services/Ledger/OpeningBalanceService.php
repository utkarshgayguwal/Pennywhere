<?php

namespace App\Services\Ledger;

use App\Enums\AuditAction;
use App\Enums\EntrySource;
use App\Enums\SystemAccount;
use App\Models\BankAccount;
use App\Models\JournalEntry;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;

class OpeningBalanceService
{
    public function __construct(private readonly LedgerService $ledger, private readonly MonthLock $lock) {}

    /**
     * Makes the ledger agree with the account's opening balance, replacing any earlier opening entry.
     * Without a date there is nothing to post yet.
     */
    public function sync(BankAccount $account): void
    {
        $oldDates = $this->remove($account);
        $balance = BigDecimal::of($account->opening_balance);
        $isPosted = $account->opening_date !== null && ! $balance->isZero();

        $this->lock->record($account->user_id, [...$oldDates, ...($isPosted ? [$account->opening_date] : [])], AuditAction::OpeningBalanceChanged, $account, [
            'account' => $account->nickname,
            'balance' => (string) $balance->toScale(2),
        ]);

        if (! $isPosted) {
            return;
        }

        $user = $account->user;
        $bank = $account->ledgerAccount;
        $equity = $user->ledgerAccounts()->system(SystemAccount::OpeningBalances)->firstOrFail();

        $this->ledger->move(
            $user,
            $account->opening_date->toDateString(),
            $this->description($account),
            EntrySource::OpeningBalance,
            to: $balance->isPositive() ? $bank : $equity,
            from: $balance->isPositive() ? $equity : $bank,
            amount: $balance->abs(),
        );
    }

    /** @return list<string> the dates of the entries that are gone */
    public function remove(BankAccount $account): array
    {
        $dates = $this->entries($account)->pluck('entry_date')->map->toDateString()->all();
        $this->lock->ensureOpen($account->user_id, $dates);
        $this->entries($account)->delete();

        return $dates;
    }

    /** A new name of the account is no change to the books, so closed months allow it. */
    public function rename(BankAccount $account): void
    {
        $this->entries($account)->update(['description' => $this->description($account)]);
    }

    private function description(BankAccount $account): string
    {
        return "Opening balance of {$account->nickname}";
    }

    /** @return Builder<JournalEntry> */
    private function entries(BankAccount $account): Builder
    {
        return JournalEntry::where('user_id', $account->user_id)
            ->where('source', EntrySource::OpeningBalance)
            ->whereRelation('lines', 'ledger_account_id', $account->ledger_account_id);
    }
}
