<?php

namespace App\Widgets;

use App\Enums\GoalStatus;
use App\Models\User;
use App\Services\Goals\GoalService;
use App\Services\Reports\Period;

/**
 * The goals that end soonest, and reached ones last. They are always as of today, whatever the period.
 */
class GoalsWidget implements Widget
{
    private const int SHOWN = 5;

    public function __construct(private readonly GoalService $goals) {}

    public function data(User $user, Period $period): array
    {
        // The list comes sorted by date.
        [$reached, $open] = collect($this->goals->show($user)['goals'])->partition(fn (array $goal) => $goal['status'] === GoalStatus::Reached);

        return ['count' => $reached->count() + $open->count(), 'items' => $open->concat($reached)->take(self::SHOWN)->values()->all()];
    }
}
