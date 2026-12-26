<?php

namespace App\Services\Reports;

use App\Enums\AccountSubtype;
use App\Enums\CategoryKind;
use App\Models\JournalLine;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;

/**
 * Adds up the ledger. Refunds are already taken off, because they are on the other side of the same account.
 */
class LedgerTotals
{
    public function total(User $user, Period $period, CategoryKind $kind): BigDecimal
    {
        $sums = $this->lines($user, $period, $kind)
            ->selectRaw('SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit')
            ->first();

        return $this->net($kind, $sums->debit, $sums->credit);
    }

    /** Money paid back on loans. Money borrowed is not taken off, because it is no payment. */
    public function loanPayments(User $user, Period $period): BigDecimal
    {
        return BigDecimal::of(JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('journal_lines.user_id', $user->id)
            ->where('ledger_accounts.subtype', AccountSubtype::Loan)
            ->whereBetween('journal_entries.entry_date', $period->dates())
            ->sum('journal_lines.debit'))->toScale(2);
    }

    /** @return array<string, BigDecimal> month, such as "2026-04", => total. Months without entries are left out. */
    public function byMonth(User $user, Period $period, CategoryKind $kind): array
    {
        return $this->lines($user, $period, $kind)
            ->selectRaw("DATE_FORMAT(journal_entries.entry_date, '%Y-%m') AS month, SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit")
            ->groupBy('month')
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->month => $this->net($kind, $row->debit, $row->credit)])
            ->all();
    }

    /** @return array<int, BigDecimal> ledger account id => total. Accounts that add up to nothing are left out. */
    public function byAccount(User $user, Period $period, CategoryKind $kind): array
    {
        return $this->lines($user, $period, $kind)
            ->selectRaw('journal_lines.ledger_account_id AS id, SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit')
            ->groupBy('journal_lines.ledger_account_id')
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->id => $this->net($kind, $row->debit, $row->credit)])
            ->reject(fn (BigDecimal $amount) => $amount->isZero())
            ->all();
    }

    /** @return array<int, BigDecimal> top-level spending category id => total with its sub-categories */
    public function byTopCategory(User $user, Period $period): array
    {
        return $this->lines($user, $period, CategoryKind::Expense)
            ->selectRaw('COALESCE(ledger_accounts.parent_id, ledger_accounts.id) AS id, SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit')
            ->groupByRaw('COALESCE(ledger_accounts.parent_id, ledger_accounts.id)')
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->id => $this->net(CategoryKind::Expense, $row->debit, $row->credit)])
            ->all();
    }

    private function lines(User $user, Period $period, CategoryKind $kind): Builder
    {
        return JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('journal_lines.user_id', $user->id)
            ->where('ledger_accounts.type', $kind->type())
            ->where('ledger_accounts.subtype', $kind->subtype())
            ->whereBetween('journal_entries.entry_date', $period->dates())
            ->toBase();
    }

    /** Spending and investments grow on the debit side, income on the credit side. */
    private function net(CategoryKind $kind, ?string $debit, ?string $credit): BigDecimal
    {
        [$plus, $minus] = $kind === CategoryKind::Income ? [$credit, $debit] : [$debit, $credit];

        return BigDecimal::of($plus ?? '0')->minus($minus ?? '0')->toScale(2);
    }
}
