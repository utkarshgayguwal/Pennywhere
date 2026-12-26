<?php

namespace App\Services\Ledger;

use App\Enums\AccountType;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;

/**
 * The books as an accountant reads them. A balance above zero is a debit balance, one below zero a credit balance.
 */
class GeneralLedger
{
    /**
     * The balance of every account at the end of a day. Both sides add up to the same total when the books are right.
     *
     * @return array{date: string, accounts: list<array{id: int, code: ?string, name: string, type: AccountType, debit: ?string, credit: ?string}>, total_debit: string, total_credit: string}
     */
    public function trialBalance(User $user, string $date): array
    {
        $balances = $this->lines()
            ->where('journal_lines.user_id', $user->id)
            ->where('journal_entries.entry_date', '<=', $date)
            ->groupBy('journal_lines.ledger_account_id')
            ->selectRaw('journal_lines.ledger_account_id AS id, SUM(journal_lines.debit - journal_lines.credit) AS balance')
            ->pluck('balance', 'id')
            ->map(fn (string $balance) => BigDecimal::of($balance)->toScale(2))
            ->reject(fn (BigDecimal $balance) => $balance->isZero());

        $order = array_flip(array_column(AccountType::cases(), 'value'));
        $rows = [];
        $debits = $credits = BigDecimal::zero()->toScale(2);

        $accounts = $user->ledgerAccounts()->with('parent')->findMany($balances->keys())
            ->sortBy(fn (LedgerAccount $account) => [$order[$account->type->value], $account->code ?? $account->parent?->code, $account->name]);

        foreach ($accounts as $account) {
            $balance = $balances[$account->id];
            $isDebit = $balance->isPositive();
            $debits = $isDebit ? $debits->plus($balance) : $debits;
            $credits = $isDebit ? $credits : $credits->minus($balance);

            $rows[] = [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->fullName(),
                'type' => $account->type,
                'debit' => $isDebit ? (string) $balance : null,
                'credit' => $isDebit ? null : (string) $balance->negated(),
            ];
        }

        return ['date' => $date, 'accounts' => $rows, 'total_debit' => (string) $debits, 'total_credit' => (string) $credits];
    }

    /**
     * The entries of one account, oldest first, each with the balance after it.
     *
     * @return LengthAwarePaginator<int, JournalLine>
     */
    public function entries(LedgerAccount $account, Period $period): LengthAwarePaginator
    {
        // Added up over all entries of the account, so that a page or a period does not start again from zero.
        $running = $this->lines()
            ->where('journal_lines.ledger_account_id', $account->id)
            ->selectRaw('journal_lines.id, journal_entries.entry_date, SUM(journal_lines.debit - journal_lines.credit) OVER (ORDER BY journal_entries.entry_date, journal_lines.id) AS balance');

        return JournalLine::query()
            ->joinSub($running, 'running', 'running.id', '=', 'journal_lines.id')
            ->whereBetween('running.entry_date', $period->dates())
            ->orderBy('running.entry_date')
            ->orderBy('journal_lines.id')
            ->select('journal_lines.*', 'running.balance')
            ->with('journalEntry.lines.ledgerAccount.parent', 'journalEntry.bankTransactions.bankAccount')
            ->paginate(50);
    }

    /** @return array{opening: string, debit: string, credit: string, closing: string} */
    public function summary(LedgerAccount $account, Period $period): array
    {
        [$from, $to] = $period->dates();
        $sums = $this->lines()
            ->where('journal_lines.ledger_account_id', $account->id)
            ->where('journal_entries.entry_date', '<=', $to)
            ->selectRaw('SUM(CASE WHEN journal_entries.entry_date < ? THEN journal_lines.debit - journal_lines.credit ELSE 0 END) AS opening', [$from])
            ->selectRaw('SUM(CASE WHEN journal_entries.entry_date >= ? THEN journal_lines.debit ELSE 0 END) AS debit', [$from])
            ->selectRaw('SUM(CASE WHEN journal_entries.entry_date >= ? THEN journal_lines.credit ELSE 0 END) AS credit', [$from])
            ->first();
        [$opening, $debit, $credit] = array_map(
            fn (?string $sum) => BigDecimal::of($sum ?? '0')->toScale(2),
            [$sums->opening, $sums->debit, $sums->credit],
        );

        return [
            'opening' => (string) $opening,
            'debit' => (string) $debit,
            'credit' => (string) $credit,
            'closing' => (string) $opening->plus($debit)->minus($credit),
        ];
    }

    private function lines(): Builder
    {
        return JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->toBase();
    }
}
