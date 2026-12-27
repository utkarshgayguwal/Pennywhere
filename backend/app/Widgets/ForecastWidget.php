<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\Forecast\ForecastService;
use App\Services\Reports\Period;

/**
 * What the bank accounts will probably hold in the next months. Always from today on, whatever the period.
 */
class ForecastWidget implements Widget
{
    private const int MONTHS_AHEAD = 3;

    public function __construct(private readonly ForecastService $forecast) {}

    public function data(User $user, Period $period): array
    {
        ['problem' => $problem, 'now' => $now, 'months' => $months, 'runs_out' => $runsOut] = $this->forecast->show($user, self::MONTHS_AHEAD);
        // Months missing from the statements are part of the sum, but have passed already.
        $coming = array_filter($months, fn (array $month) => $month['month'] >= Period::today()->format('Y-m'));

        return ['problem' => $problem, 'now' => $now, 'runs_out' => $runsOut, 'months' => array_values(array_map(
            fn (array $month) => ['month' => $month['month'], 'end' => $month['end']],
            $coming,
        ))];
    }
}
