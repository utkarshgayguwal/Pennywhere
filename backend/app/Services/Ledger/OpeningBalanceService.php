<?php

namespace App\Services\Ledger;

use App\Enums\AuditAction;
use App\Enums\EntrySource;
use App\Enums\SystemAccount;
use App\Models\BankAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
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
        $isPosted = $account->opening_date !== null && ! $balance->minus($this->alreadyThere($account))->isZero();

        $this->lock->record($account->user_id, [...$oldDates, ...($isPosted ? [$account->opening_date] : [])], AuditAction::OpeningBalanceChanged, $account, [
            'account' => $account->nickname,
            'balance' => (string) $balance->toScale(2),
        ]);

        $this->post($account);
    }

    /**
     * Transfers can put money in the account before its first statement starts. The bank counts that money in the
     * opening balance too, so only the rest is posted. Call this after such a transfer is added or taken away.
     */
    public function adjust(BankAccount $account): void
    {
        if ($account->opening_date === null) {
            return;
        }

        $posted = JournalLine::where('ledger_account_id', $account->ledger_account_id)
            ->whereIn('journal_entry_id', $this->entries($account)->select('id'))
            ->toBase()
            ->selectRaw('SUM(debit - credit) AS total')
            ->value('total');

        if (! BigDecimal::of($account->opening_balance)->minus($this->alreadyThere($account))->isEqualTo($posted ?? '0')) {
            $this->remove($account);
            $this->post($account);
        }
    }

    private function post(BankAccount $account): void
    {
        $balance = $account->opening_date === null
            ? BigDecimal::zero()
            : BigDecimal::of($account->opening_balance)->minus($this->alreadyThere($account));

        if ($balance->isZero()) {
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

    /** What transfers brought before the opening date. Those whose row is in a statement are counted with that row instead. */
    private function alreadyThere(BankAccount $account): BigDecimal
    {
        if ($account->opening_date === null) {
            return BigDecimal::zero();
        }

        return BigDecimal::of(JournalLine::where('ledger_account_id', $account->ledger_account_id)
            ->whereHas('journalEntry', fn (Builder $entry) => $entry
                ->where('entry_date', '<', $account->opening_date->toDateString())
                ->whereNot('source', EntrySource::OpeningBalance)
                ->whereDoesntHave('bankTransactions', fn (Builder $row) => $row->where('bank_account_id', $account->id)))
            ->toBase()
            ->selectRaw('SUM(debit - credit) AS total')
            ->value('total') ?? '0')->toScale(2);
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
