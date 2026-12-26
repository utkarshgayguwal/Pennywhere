<?php

namespace App\Services\Admin;

use App\Enums\AccountType;
use App\Models\JournalLine;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\JoinClause;

/**
 * Spending of all users together, by month and category, built so that nobody's own spending can be worked out from it:
 *
 * - An amount is there only when at least 10 users are in it. Other amounts are left out, also from every sum, because
 *   a sum with them would give them away by subtraction.
 * - Only months that have ended, because looking twice at a running month would show what one person spent in between.
 */
class AllUserTotals
{
    public const int LEAST_USERS = 10;

    /** @return array{least_users: int, months: list<string>, categories: list<array{name: string, amounts: list<?string>, total: string}>, amounts: list<?string>, total: string} */
    public function show(int $months): array
    {
        $firstOfMonth = Period::today()->startOfMonth();
        $period = Period::between($firstOfMonth->subMonths($months)->toDateString(), $firstOfMonth->subDay()->toDateString());
        $names = $period->monthNames();
        $byCategory = [];

        foreach ($this->cells($period) as $cell) {
            $byCategory[$cell->name][$cell->month] = BigDecimal::of($cell->amount)->toScale(2);
        }

        $row = function (array $amounts) use ($names): array {
            return [
                'amounts' => array_map(fn (string $month) => isset($amounts[$month]) ? (string) $amounts[$month] : null, $names),
                'total' => $this->sum($amounts),
            ];
        };
        $categories = array_map(fn (string $name, array $amounts) => ['name' => $name, ...$row($amounts)], array_map(strval(...), array_keys($byCategory)), $byCategory);
        usort($categories, fn (array $a, array $b) => $b['total']->compareTo($a['total']) ?: $a['name'] <=> $b['name']);
        $all = [];

        foreach ($names as $month) {
            $shown = array_filter(array_column($byCategory, $month));

            if ($shown !== []) {
                $all[$month] = $this->sum($shown);
            }
        }

        return [
            'least_users' => self::LEAST_USERS,
            'months' => $names,
            'categories' => array_map(fn (array $category) => [...$category, 'total' => (string) $category['total']], $categories),
            ...$row($all),
            'total' => (string) $this->sum($all),
        ];
    }

    /**
     * Categories are the user's own, so they are put together by name. One that few people have never gets 10 users.
     *
     * @return iterable<object{name: string, month: string, amount: string}>
     */
    private function cells(Period $period): iterable
    {
        return JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->join('ledger_accounts AS tops', fn (JoinClause $join) => $join->whereRaw('tops.id = COALESCE(ledger_accounts.parent_id, ledger_accounts.id)'))
            ->where('ledger_accounts.type', AccountType::Expense)
            ->whereBetween('journal_entries.entry_date', $period->dates())
            ->groupByRaw("tops.name, DATE_FORMAT(journal_entries.entry_date, '%Y-%m')")
            ->havingRaw('COUNT(DISTINCT journal_lines.user_id) >= ?', [self::LEAST_USERS])
            ->selectRaw("MIN(tops.name) AS name, DATE_FORMAT(journal_entries.entry_date, '%Y-%m') AS month, SUM(journal_lines.debit - journal_lines.credit) AS amount")
            ->toBase()
            ->get();
    }

    /** @param array<array-key, BigDecimal> $amounts */
    private function sum(array $amounts): BigDecimal
    {
        return array_reduce($amounts, fn (BigDecimal $sum, BigDecimal $amount) => $sum->plus($amount), BigDecimal::of('0.00'));
    }
}
