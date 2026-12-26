<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\Budgets\BudgetService;
use App\Services\Reports\Period;

/**
 * The limits closest to being used up. A longer period shows the last month in it that has begun.
 */
class BudgetsWidget implements Widget
{
    private const int SHOWN = 5;

    public function __construct(private readonly BudgetService $budgets) {}

    public function data(User $user, Period $period): array
    {
        $day = $period->to->min(Period::today())->max($period->from);
        ['month' => $month, 'items' => $items, 'total' => $total] = $this->budgets->show($user, Period::month($day->format('Y-m')));

        return ['month' => $month, 'count' => count($items), 'items' => array_slice($items, 0, self::SHOWN), 'total' => $total];
    }
}
