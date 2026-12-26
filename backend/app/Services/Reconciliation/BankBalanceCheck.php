<?php

namespace App\Services\Reconciliation;

use App\Enums\EntrySource;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalLine;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

/**
 * Compares what the ledger says an account held at the end of a day with what the bank printed.
 */
class BankBalanceCheck
{
    /** The order in which the bank printed its rows. The day a payment counts from can be a little earlier than that. */
    private const string PRINTED_DAY = 'COALESCE(bank_transactions.post_date, bank_transactions.transaction_date)';

    private const string CHANGE = "CASE WHEN bank_transactions.direction = 'in' THEN bank_transactions.amount ELSE -bank_transactions.amount END";

    /**
     * Accounts that had not started by that day are left out.
     *
     * @return list<array{id: int, nickname: string, ledger_balance: string, bank_balance: ?string, on_the_way: string, difference: ?string, last_row_date: ?string, gaps: list<array{after: string, before: string, amount: string}>, only_in_records: list<array{date: string, description: string, amount: string, by_hand: bool}>}>
     */
    public function at(User $user, CarbonImmutable $day): array
    {
        return $user->bankAccounts()->orderBy('nickname')->get()
            ->filter(fn (BankAccount $account) => $account->opening_date !== null && $account->opening_date <= $day)
            ->map(fn (BankAccount $account) => $this->check($account, $day->toDateString()))
            ->values()
            ->all();
    }

    /** @return array{id: int, nickname: string, ledger_balance: string, bank_balance: ?string, on_the_way: string, difference: ?string, last_row_date: ?string, gaps: list<array{after: string, before: string, amount: string}>, only_in_records: list<array{date: string, description: string, amount: string, by_hand: bool}>} */
    private function check(BankAccount $account, string $day): array
    {
        $ledger = $this->ledgerBalance($account, $day);
        $bank = $this->bankBalance($account, $day);
        $onTheWay = $this->onTheWay($account, $day);
        $difference = $bank === null ? null : $ledger->minus($onTheWay)->minus($bank);

        return [
            'id' => $account->id,
            'nickname' => $account->nickname,
            'ledger_balance' => (string) $ledger,
            'bank_balance' => $bank === null ? null : (string) $bank,
            'on_the_way' => (string) $onTheWay,
            'difference' => $difference === null ? null : (string) $difference,
            'last_row_date' => $this->rows($account)->max('transaction_date'),
            'gaps' => $difference === null || $difference->isZero() ? [] : $this->gaps($account, $day),
            'only_in_records' => $difference === null || $difference->isZero() ? [] : $this->onlyInRecords($account, $day),
        ];
    }

    private function ledgerBalance(BankAccount $account, string $day): BigDecimal
    {
        return $this->decimal(JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.ledger_account_id', $account->ledger_account_id)
            ->where('journal_entries.entry_date', '<=', $day)
            ->toBase()
            ->selectRaw('SUM(journal_lines.debit - journal_lines.credit) AS total')
            ->value('total'));
    }

    /** The balance printed beside the last row of that day, or null when no row is that old. */
    private function bankBalance(BankAccount $account, string $day): ?BigDecimal
    {
        $last = $this->rows($account)
            ->where('bank_transactions.transaction_date', '<=', $day)
            ->orderByRaw(self::PRINTED_DAY.' DESC, statement_imports.period_start DESC, bank_transactions.id DESC')
            ->selectRaw('bank_transactions.id, bank_transactions.balance_after, statement_imports.period_start, '.self::PRINTED_DAY.' AS printed_day')
            ->first();

        if ($last === null) {
            return null;
        }

        // Rows printed before it that count from a later day are in its balance, but not in this one.
        $later = $this->rows($account)
            ->where('bank_transactions.transaction_date', '>', $day)
            ->whereRaw('('.self::PRINTED_DAY.', statement_imports.period_start, bank_transactions.id) < (?, ?, ?)', [$last->printed_day, $last->period_start, $last->id])
            ->selectRaw('SUM('.self::CHANGE.') AS total')
            ->value('total');

        return $this->decimal($last->balance_after)->minus($this->decimal($later));
    }

    /**
     * A transfer between own accounts is one ledger entry with one date, but the two banks can print it on different
     * days. In between, the ledger already shows it in an account whose bank does not, or the other way round.
     */
    private function onTheWay(BankAccount $account, string $day): BigDecimal
    {
        $sum = fn (string $entry, string $row) => $this->decimal($this->rows($account)
            ->join('journal_entries', 'journal_entries.id', '=', 'bank_transactions.journal_entry_id')
            ->where('journal_entries.entry_date', $entry, $day)
            ->where('bank_transactions.transaction_date', $row, $day)
            ->selectRaw('SUM('.self::CHANGE.') AS total')
            ->value('total'));

        return $sum('<=', '>')->minus($sum('>', '<='));
    }

    /**
     * Where a printed balance does not follow from the one before it: rows in between were never imported.
     *
     * @return list<array{after: string, before: string, amount: string}>
     */
    private function gaps(BankAccount $account, string $day): array
    {
        $gaps = [];
        $previous = null;
        $rows = $this->rows($account)
            ->where('bank_transactions.transaction_date', '<=', $day)
            ->orderByRaw(self::PRINTED_DAY.', statement_imports.period_start, bank_transactions.id')
            ->selectRaw('bank_transactions.transaction_date, bank_transactions.balance_after, '.self::CHANGE.' AS amount')
            ->cursor();

        foreach ($rows as $row) {
            $before = $this->decimal($row->balance_after)->minus($this->decimal($row->amount));

            if ($previous !== null && ! $before->isEqualTo($previous->balance_after)) {
                $gaps[] = [
                    'after' => $previous->transaction_date,
                    'before' => $row->transaction_date,
                    'amount' => (string) $before->minus($previous->balance_after),
                ];
            }

            $previous = $row;
        }

        return $gaps;
    }

    /**
     * Transfers the user marked and payments they added, whose row is not in this account's statements.
     *
     * @return list<array{date: string, description: string, amount: string, by_hand: bool}>
     */
    private function onlyInRecords(BankAccount $account, string $day): array
    {
        return JournalLine::where('ledger_account_id', $account->ledger_account_id)
            ->whereHas('journalEntry', fn (EloquentBuilder $entry) => $entry
                ->whereBetween('entry_date', [$account->opening_date->toDateString(), $day])
                ->whereNot('source', EntrySource::OpeningBalance)
                ->whereDoesntHave('bankTransactions', fn (EloquentBuilder $row) => $row->where('bank_account_id', $account->id)))
            ->with('journalEntry')
            ->get()
            ->map(fn (JournalLine $line) => [
                'date' => $line->journalEntry->entry_date->toDateString(),
                'description' => $line->journalEntry->description,
                'amount' => (string) $this->decimal($line->debit)->minus($line->credit),
                'by_hand' => $line->journalEntry->source === EntrySource::Manual,
            ])
            ->sortBy('date')
            ->values()
            ->all();
    }

    /** The bank's rows of this account that are in the ledger. */
    private function rows(BankAccount $account): Builder
    {
        return BankTransaction::query()
            ->join('statement_imports', 'statement_imports.id', '=', 'bank_transactions.statement_import_id')
            ->where('bank_transactions.bank_account_id', $account->id)
            ->whereNotNull('bank_transactions.journal_entry_id')
            ->toBase();
    }

    private function decimal(?string $amount): BigDecimal
    {
        return BigDecimal::of($amount ?? '0')->toScale(2);
    }
}
