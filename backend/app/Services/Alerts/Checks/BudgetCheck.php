<?php

namespace App\Services\Alerts\Checks;

use App\Models\User;
use App\Services\Budgets\BudgetService;
use App\Services\Reports\Period;
use Carbon\CarbonImmutable;

/** A part of a budget is used, and once more when all of it is. */
class BudgetCheck implements AlertCheck
{
    /** A statement often comes after its month is over, so the newest month in the records counts too. */
    private const int MONTHS_BACK = 2;

    public function __construct(private readonly BudgetService $budgets) {}

    public function find(User $user, ?string $limit): array
    {
        $today = Period::today();
        $newest = $user->journalEntries()->max('entry_date');
        $months = [$today->format('Y-m')];

        if ($newest !== null && CarbonImmutable::parse($newest) >= $today->startOfMonth()->subMonths(self::MONTHS_BACK)) {
            $months[] = CarbonImmutable::parse($newest)->min($today)->format('Y-m');
        }

        $found = [];

        foreach (array_unique($months) as $month) {
            foreach ($this->budgets->show($user, Period::month($month))['items'] as $item) {
                if ($item['used_percent'] < (int) $limit) {
                    continue;
                }

                $isOver = str_starts_with($item['left'], '-');
                // The start of the period in the key, so a yearly budget is told once and not each month.
                $found["budget:{$item['category']['id']}:{$item['from']}:".($isOver ? 'over' : 'near')] ??= [
                    'name' => $item['category']['name'],
                    'month' => $month,
                    'period' => $item['period'],
                    'used_percent' => $item['used_percent'],
                    'limit' => $item['limit'],
                    'over' => $isOver ? substr($item['left'], 1) : null,
                ];
            }
        }

        return $found;
    }
}
