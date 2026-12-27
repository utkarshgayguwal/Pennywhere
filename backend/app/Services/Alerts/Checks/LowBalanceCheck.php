<?php

namespace App\Services\Alerts\Checks;

use App\Models\User;
use App\Services\Forecast\ForecastService;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;

/** The forecast falls below an amount at the end of this month or one of the next three. */
class LowBalanceCheck implements AlertCheck
{
    private const int MONTHS_AHEAD = 3;

    public function __construct(private readonly ForecastService $forecast) {}

    public function find(User $user, ?string $limit): array
    {
        $thisMonth = Period::today()->format('Y-m');

        foreach ($this->forecast->show($user, self::MONTHS_AHEAD)['months'] as $month) {
            if ($month['month'] >= $thisMonth && BigDecimal::of($month['end'])->isLessThan($limit)) {
                return ["low:{$month['month']}" => ['month' => $month['month'], 'amount' => $month['end']]];
            }
        }

        return [];
    }
}
