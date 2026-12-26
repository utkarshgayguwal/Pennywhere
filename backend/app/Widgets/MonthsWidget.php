<?php

namespace App\Widgets;

use App\Enums\CategoryKind;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;

/**
 * Income and spending for each month.
 */
class MonthsWidget implements Widget
{
    public function __construct(private readonly LedgerTotals $totals) {}

    public function data(User $user, Period $period): array
    {
        $period = $period->widenedToMonths();
        $earned = $this->totals->byMonth($user, $period, CategoryKind::Income);
        $spent = $this->totals->byMonth($user, $period, CategoryKind::Expense);

        return ['months' => array_map(fn (string $month) => [
            'month' => $month,
            'earned' => (string) ($earned[$month] ?? '0.00'),
            'spent' => (string) ($spent[$month] ?? '0.00'),
        ], $period->monthNames())];
    }
}
