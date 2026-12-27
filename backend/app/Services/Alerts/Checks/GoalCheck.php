<?php

namespace App\Services\Alerts\Checks;

use App\Enums\GoalStatus;
use App\Models\User;
use App\Services\Goals\GoalService;
use App\Services\Reports\Period;

/** A savings goal will not be reached in time, or its date has passed. Told once a month. */
class GoalCheck implements AlertCheck
{
    public function __construct(private readonly GoalService $goals) {}

    public function find(User $user, ?string $limit): array
    {
        $month = Period::today()->format('Y-m');
        $found = [];

        foreach ($this->goals->show($user)['goals'] as $goal) {
            if (in_array($goal['status'], [GoalStatus::Behind, GoalStatus::Late], true)) {
                $found["goal:{$goal['id']}:{$goal['status']->value}:{$month}"] = [
                    'name' => $goal['name'], 'date' => $goal['target_date'], 'left' => $goal['left'], 'needed_per_month' => $goal['needed_per_month'],
                ];
            }
        }

        return $found;
    }
}
