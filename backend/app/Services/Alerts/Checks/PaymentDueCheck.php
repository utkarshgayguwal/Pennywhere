<?php

namespace App\Services\Alerts\Checks;

use App\Models\User;
use App\Services\Recurring\RecurringSchedule;
use App\Services\Reports\Period;

/** A recurring payment comes up within some days. */
class PaymentDueCheck implements AlertCheck
{
    public function __construct(private readonly RecurringSchedule $schedule) {}

    public function find(User $user, ?string $limit): array
    {
        $found = [];

        foreach ($this->schedule->due($this->schedule->activeItems($user), Period::comingDays((int) $limit)) as $due) {
            $date = $due['date']->toDateString();
            $found["due:{$due['item']->id}:{$date}"] = ['name' => $due['item']->merchant->name, 'date' => $date, 'amount' => (string) $due['amount']];
        }

        return $found;
    }
}
