<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\NetWorth\NetWorthService;
use App\Services\Reports\Period;

/**
 * What the user owns less what they owe. Always as of today, whatever the period.
 */
class NetWorthWidget implements Widget
{
    private const int MONTHS_SHOWN = 12;

    public function __construct(private readonly NetWorthService $netWorth) {}

    public function data(User $user, Period $period): array
    {
        ['net_worth' => $total, 'owned' => $owned, 'owed' => $owed, 'change' => $change, 'months' => $months] = $this->netWorth->show($user);

        return ['net_worth' => $total, 'owned' => $owned, 'owed' => $owed, 'change' => $change, 'months' => array_slice($months, -self::MONTHS_SHOWN)];
    }
}
