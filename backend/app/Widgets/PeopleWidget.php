<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\People\PeopleService;
use App\Services\Reports\Period;

/** Who owes the most, in either direction. It is always as of today, whatever the period. */
class PeopleWidget implements Widget
{
    private const int SHOWN = 5;

    public function __construct(private readonly PeopleService $people) {}

    public function data(User $user, Period $period): array
    {
        $all = $this->people->show($user);
        $open = array_values(array_filter($all['people'], fn (array $person) => $person['balance'] !== '0.00'));

        return ['owed_to_you' => $all['owed_to_you'], 'you_owe' => $all['you_owe'], 'count' => count($open), 'items' => array_slice($open, 0, self::SHOWN)];
    }
}
