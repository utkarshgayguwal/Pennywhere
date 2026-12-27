<?php

namespace App\Services\Alerts\Checks;

use App\Models\User;
use App\Services\Recurring\RecurringSchedule;
use App\Services\Reports\Period;

/** The last time, a recurring payment cost more than the time before. */
class PriceRiseCheck implements AlertCheck
{
    private const int DAYS_BACK = 60;

    public function __construct(private readonly RecurringSchedule $schedule) {}

    public function find(User $user, ?string $limit): array
    {
        $found = [];
        $since = Period::today()->subDays(self::DAYS_BACK);

        foreach ($this->schedule->activeItems($user) as $item) {
            $rise = $item->priceRise();
            $last = $item->lastPayment();

            if ($rise !== null && $last->transaction_date >= $since) {
                $found["rise:{$last->id}"] = ['name' => $item->merchant->name, 'date' => $last->transaction_date->toDateString(), 'amount' => $last->amount, 'rise' => (string) $rise];
            }
        }

        return $found;
    }
}
