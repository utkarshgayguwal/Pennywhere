<?php

namespace App\Widgets;

use App\Enums\CategoryKind;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * Spending for each top-level category, with its sub-categories.
 */
class CategoriesWidget implements Widget
{
    public function __construct(private readonly LedgerTotals $totals) {}

    public function data(User $user, Period $period): array
    {
        $amounts = $this->totals->byAccount($user, $period, CategoryKind::Expense);
        $accounts = $user->ledgerAccounts()->ofKind(CategoryKind::Expense)->get()->keyBy('id');
        $groups = [];

        foreach ($amounts as $id => $amount) {
            $topId = $accounts[$id]->parent_id ?? $id;
            $groups[$topId]['total'] = ($groups[$topId]['total'] ?? BigDecimal::zero())->plus($amount);
            $groups[$topId]['parts'][] = ['id' => $id, 'name' => $accounts[$id]->name, 'amount' => $amount];
        }

        $total = array_reduce($amounts, fn (BigDecimal $sum, BigDecimal $amount) => $sum->plus($amount), BigDecimal::of('0.00'));
        uasort($groups, fn (array $a, array $b) => $b['total']->compareTo($a['total']));

        $categories = [];

        foreach ($groups as $topId => $group) {
            usort($group['parts'], fn (array $a, array $b) => $b['amount']->compareTo($a['amount']));

            $categories[] = [
                'id' => $topId,
                'name' => $accounts[$topId]->name,
                'colour' => $accounts[$topId]->colour,
                'amount' => (string) $group['total'],
                'share' => $this->share($group['total'], $total),
                'parts' => array_map(fn (array $part) => [...$part, 'amount' => (string) $part['amount']], $group['parts']),
            ];
        }

        return ['total' => (string) $total, 'categories' => $categories];
    }

    /** A percentage such as "12.5". There is none when refunds are larger than the spending. */
    private function share(BigDecimal $amount, BigDecimal $total): ?string
    {
        return $amount->isNegative() || ! $total->isPositive()
            ? null
            : (string) $amount->multipliedBy(100)->dividedBy($total, 1, RoundingMode::HalfUp);
    }
}
