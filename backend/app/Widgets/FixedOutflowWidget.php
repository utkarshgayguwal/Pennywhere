<?php

namespace App\Widgets;

use App\Enums\RecurringStatus;
use App\Models\User;
use App\Services\Recurring\RecurringSchedule;
use App\Services\Recurring\RecurringService;
use App\Services\Reports\Period;

/**
 * What leaves every month regardless, and what is due next. It is about now, whatever period the dashboard shows.
 */
class FixedOutflowWidget implements Widget
{
    private const int DAYS_AHEAD = 31;

    private const int SHOWN = 5;

    public function __construct(private readonly RecurringSchedule $schedule) {}

    public function data(User $user, Period $period): array
    {
        $items = $this->schedule->activeItems($user);
        $due = $this->schedule->due($items, Period::comingDays(self::DAYS_AHEAD));

        return [
            'monthly_total' => (string) RecurringService::monthlyTotal($items),
            'count' => $items->count(),
            'suggestions' => $user->recurringItems()->where('status', RecurringStatus::Suggested)->count(),
            'next' => array_map(fn (array $payment) => [
                'id' => $payment['item']->id,
                'name' => $payment['item']->merchant->name,
                'date' => $payment['date']->toDateString(),
                'amount' => (string) $payment['amount'],
            ], array_slice($due, 0, self::SHOWN)),
        ];
    }
}
