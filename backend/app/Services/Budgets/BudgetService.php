<?php

namespace App\Services\Budgets;

use App\Enums\BudgetPeriod;
use App\Enums\CategoryKind;
use App\Models\Budget;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Limits on spending. What was spent always comes from the ledger, so a budget itself holds no totals.
 */
class BudgetService
{
    /** How many months before the one on screen the usual spending is taken from. */
    private const int USUAL_MONTHS = 3;

    public function __construct(private readonly LedgerTotals $totals) {}

    /** @return array<string, mixed> every limit that counts in a month, and how much of it is used */
    public function show(User $user, Period $month): array
    {
        $spentInMonth = $this->spent($user, $month);
        $budgets = $this->inForce($user, $month);
        $spentInYear = $budgets->contains('period_type', BudgetPeriod::Year) ? $this->spent($user, $month->yearToEnd()) : [];

        $items = $budgets->map(function (Budget $budget) use ($month, $spentInMonth, $spentInYear): array {
            $isYearly = $budget->period_type === BudgetPeriod::Year;
            $spent = ($isYearly ? $spentInYear : $spentInMonth)[$budget->ledger_account_id] ?? $this->zero();
            [$from, $to] = ($isYearly ? $month->yearToEnd() : $month)->dates();

            return [
                'category' => [
                    'id' => $budget->ledger_account_id,
                    'name' => $budget->category->fullName(),
                    'colour' => $budget->category->colour,
                ],
                'period' => $budget->period_type,
                'from' => $from,
                'to' => $to,
                ...$this->compare(BigDecimal::of($budget->amount), $spent),
            ];
        })->sortBy([['used_percent', 'desc'], ['category.name', 'asc']])->values();

        // A sub-category is part of its parent, so it is not counted a second time.
        $outer = fn (Collection $some) => $some->reject(fn (Budget $budget) => $some->contains('ledger_account_id', $budget->category->parent_id));
        $monthly = $outer($budgets->where('period_type', BudgetPeriod::Month));
        $sum = fn (Collection $some) => $some->reduce(
            fn (BigDecimal $sum, Budget $budget) => $sum->plus($spentInMonth[$budget->ledger_account_id] ?? 0), $this->zero(),
        );
        $total = $monthly->isEmpty() ? null : $this->compare(
            $monthly->reduce(fn (BigDecimal $sum, Budget $budget) => $sum->plus($budget->amount), $this->zero()), $sum($monthly),
        );
        $daysLeft = $month->daysLeft();

        return [
            'month' => $month->monthNames()[0],
            'items' => $items->all(),
            'total' => $total,
            // How much can go each day, today included, until the month is over.
            'per_day' => $total === null || $daysLeft === null || ! BigDecimal::of($total['left'])->isPositive()
                ? null
                : (string) BigDecimal::of($total['left'])->dividedBy($daysLeft, 2, RoundingMode::HalfUp),
            'without_budget' => (string) $this->totals->total($user, $month, CategoryKind::Expense)->minus($sum($outer($budgets))),
            'usual' => (object) $this->usual($user, $month),
        ];
    }

    /** Counts from this month on. Months before it keep the limit they had. */
    public function set(LedgerAccount $category, Period $month, BudgetPeriod $period, string $amount): void
    {
        $this->startFrom($category, $month, ['period_type' => $period, 'amount' => $amount]);
    }

    public function stop(LedgerAccount $category, Period $month): void
    {
        $this->startFrom($category, $month, null);
    }

    /** Before a category becomes part of another. The limit of the one that stays wins. */
    public function merge(LedgerAccount $category, LedgerAccount $into): void
    {
        $budgets = Budget::where('ledger_account_id', $category->id);

        Budget::where('ledger_account_id', $into->id)->exists() ? $budgets->delete() : $budgets->update(['ledger_account_id' => $into->id]);
    }

    /** @param array{period_type: BudgetPeriod, amount: string}|null $limit */
    private function startFrom(LedgerAccount $category, Period $month, ?array $limit): void
    {
        DB::transaction(function () use ($category, $month, $limit): void {
            // Two changes at the same moment wait for each other here.
            LedgerAccount::whereKey($category->id)->lockForUpdate()->first();
            $budgets = fn () => Budget::where('ledger_account_id', $category->id);
            $budgets()->where('starts_on', '>=', $month->from->toDateString())->delete();
            $before = $budgets()->latest('starts_on')->first();

            // Nothing to stop.
            if ($limit === null && $before?->amount === null) {
                return;
            }

            Budget::create([
                'user_id' => $category->user_id,
                'ledger_account_id' => $category->id,
                'starts_on' => $month->from,
                ...($limit ?? ['period_type' => $before->period_type, 'amount' => null]),
            ]);
        });
    }

    /** @return Collection<int, Budget> */
    private function inForce(User $user, Period $month): Collection
    {
        return Budget::with('category.parent')
            ->where('user_id', $user->id)
            ->where('starts_on', '<=', $month->from->toDateString())
            ->orderBy('starts_on')
            ->get()
            ->keyBy('ledger_account_id')
            ->reject(fn (Budget $budget) => $budget->amount === null)
            ->toBase()
            ->values();
    }

    /** @return array<int, BigDecimal> category id => what was spent in it and in its sub-categories */
    private function spent(User $user, Period $period): array
    {
        $own = $this->totals->byAccount($user, $period, CategoryKind::Expense);
        $spent = $own;

        foreach (LedgerAccount::whereKey(array_keys($own))->whereNotNull('parent_id')->pluck('parent_id', 'id') as $id => $parentId) {
            $spent[$parentId] = ($spent[$parentId] ?? $this->zero())->plus($own[$id]);
        }

        return $spent;
    }

    /** @return array<int, string> category id => spent in a month on average, to help choose a limit */
    private function usual(User $user, Period $month): array
    {
        $first = $user->journalEntries()->min('entry_date');
        $months = $first === null ? null : $month->monthsBefore(self::USUAL_MONTHS, $first);

        return $months === null ? [] : array_map(
            fn (BigDecimal $amount) => (string) $amount->dividedBy(count($months->monthNames()), 2, RoundingMode::HalfUp),
            array_filter($this->spent($user, $months), fn (BigDecimal $amount) => $amount->isPositive()),
        );
    }

    /** @return array{limit: string, spent: string, left: string, used_percent: int} */
    private function compare(BigDecimal $limit, BigDecimal $spent): array
    {
        return [
            'limit' => (string) $limit->toScale(2),
            'spent' => (string) $spent->toScale(2),
            'left' => (string) $limit->minus($spent)->toScale(2),
            // Rounded down, so that 100 always means that nothing is left.
            'used_percent' => $spent->isPositive() ? $spent->multipliedBy(100)->dividedBy($limit, 0, RoundingMode::Down)->toInt() : 0,
        ];
    }

    private function zero(): BigDecimal
    {
        return BigDecimal::of('0.00');
    }
}
