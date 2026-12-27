<?php

namespace App\Services\Reports;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Enums\CategoryKind;
use App\Models\JournalLine;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;

/**
 * Adds up the ledger. Refunds are already taken off, because they are on the other side of the same account.
 */
class LedgerTotals
{
    public function total(User $user, Period $period, CategoryKind $kind): BigDecimal
    {
        return $this->sum($kind, $this->lines($user, $period, $kind));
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

    /** One category with its sub-categories. */
    public function forCategory(User $user, Period $period, CategoryKind $kind, int $id): BigDecimal
    {
        return $this->sum($kind, $this->lines($user, $period, $kind)
            ->where(fn (Builder $query) => $query->where('ledger_accounts.id', $id)->orWhere('ledger_accounts.parent_id', $id)));
    }

    /** Spending with one tag. */
    public function forTag(User $user, Period $period, int $tagId): BigDecimal
    {
        return $this->sum(CategoryKind::Expense, $this->lines($user, $period, CategoryKind::Expense)
            ->join('journal_entry_tag', 'journal_entry_tag.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entry_tag.tag_id', $tagId));
    }

    /** @return array<int, BigDecimal> shop or person id => spending there */
    public function byMerchant(User $user, Period $period): array
    {
        return $this->lines($user, $period, CategoryKind::Expense)
            ->join('bank_transactions', 'bank_transactions.journal_entry_id', '=', 'journal_entries.id')
            ->whereNotNull('bank_transactions.merchant_id')
            ->selectRaw('bank_transactions.merchant_id AS id, SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit')
            ->groupBy('bank_transactions.merchant_id')
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->id => $this->net(CategoryKind::Expense, $row->debit, $row->credit)])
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

    /** @return array<int, array<string, BigDecimal>> top-level category id => month => total with its sub-categories */
    public function byTopCategoryAndMonth(User $user, Period $period, CategoryKind $kind): array
    {
        $totals = [];
        $rows = $this->lines($user, $period, $kind)
            ->selectRaw("COALESCE(ledger_accounts.parent_id, ledger_accounts.id) AS id, DATE_FORMAT(journal_entries.entry_date, '%Y-%m') AS month, SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit")
            ->groupByRaw('COALESCE(ledger_accounts.parent_id, ledger_accounts.id), month')
            ->get();

        foreach ($rows as $row) {
            $totals[$row->id][$row->month] = $this->net($kind, $row->debit, $row->credit);
        }

        return $totals;
    }

    /**
     * Everything that added to the money in banks, cash and wallets (above zero) or took from it (below zero), by top-level account.
     *
     * @return Collection<int, object{id: int, name: string, colour: ?string, type: string, amount: BigDecimal}>
     */
    public function flows(User $user, Period $period): Collection
    {
        return JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->join('ledger_accounts AS tops', fn (JoinClause $join) => $join->whereRaw('tops.id = COALESCE(ledger_accounts.parent_id, ledger_accounts.id)'))
            ->where('journal_lines.user_id', $user->id)
            // What an account started with came in before its records did.
            ->whereNot('ledger_accounts.type', AccountType::Equity)
            ->where(fn (EloquentBuilder $query) => $query->whereNull('ledger_accounts.subtype')
                ->orWhereNotIn('ledger_accounts.subtype', [AccountSubtype::Bank, AccountSubtype::Cash, AccountSubtype::Wallet]))
            ->whereBetween('journal_entries.entry_date', $period->dates())
            ->groupBy('tops.id', 'tops.name', 'tops.colour', 'tops.type')
            ->selectRaw('tops.id, tops.name, tops.colour, tops.type, SUM(journal_lines.credit - journal_lines.debit) AS amount')
            ->toBase()
            ->get()
            ->each(fn (object $flow) => $flow->amount = BigDecimal::of($flow->amount)->toScale(2))
            ->reject(fn (object $flow) => $flow->amount->isZero())
            ->values();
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

    private function sum(CategoryKind $kind, Builder $lines): BigDecimal
    {
        $sums = $lines->selectRaw('SUM(journal_lines.debit) AS debit, SUM(journal_lines.credit) AS credit')->first();

        return $this->net($kind, $sums->debit, $sums->credit);
    }

    /** Spending and investments grow on the debit side, income on the credit side. */
    private function net(CategoryKind $kind, ?string $debit, ?string $credit): BigDecimal
    {
        [$plus, $minus] = $kind === CategoryKind::Income ? [$credit, $debit] : [$debit, $credit];

        return BigDecimal::of($plus ?? '0')->minus($minus ?? '0')->toScale(2);
    }
}
