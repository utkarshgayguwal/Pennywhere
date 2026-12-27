<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\Alerts\AlertService;
use App\Services\Reports\Period;

/** The alerts that are not read yet. They are always about now, whatever the period. */
class AlertsWidget implements Widget
{
    private const int SHOWN = 5;

    public function __construct(private readonly AlertService $alerts) {}

    public function data(User $user, Period $period): array
    {
        $unread = array_values(array_filter($this->alerts->current($user), fn (array $alert) => ! $alert['is_read']));

        return ['count' => count($unread), 'items' => array_slice($unread, 0, self::SHOWN)];
    }
}
