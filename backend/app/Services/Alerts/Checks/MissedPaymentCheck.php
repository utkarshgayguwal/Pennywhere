<?php

namespace App\Services\Alerts\Checks;

use App\Models\User;
use App\Services\Recurring\RecurringSchedule;

/** A statement reaches past a due date, but the payment is not in it. */
class MissedPaymentCheck implements AlertCheck
{
    public function __construct(private readonly RecurringSchedule $schedule) {}

    public function find(User $user, ?string $limit): array
    {
        $found = [];

        foreach ($this->schedule->activeItems($user) as $item) {
            $date = $this->schedule->missedDate($item)?->toDateString();

            if ($date !== null) {
                $found["missed:{$item->id}:{$date}"] = ['name' => $item->merchant->name, 'date' => $date];
            }
        }

        return $found;
    }
}
