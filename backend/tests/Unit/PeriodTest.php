<?php

namespace Tests\Unit;

use App\Services\Reports\Period;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PeriodTest extends TestCase
{
    #[TestWith(['2026-03-01', '2026-03-31', '2026-02-01', '2026-02-28'])]
    #[TestWith(['2026-01-01', '2026-03-31', '2025-10-01', '2025-12-31'])]
    #[TestWith(['2025-01-01', '2025-12-31', '2024-01-01', '2024-12-31'])]
    #[TestWith(['2026-04-10', '2026-04-19', '2026-03-31', '2026-04-09'])]
    #[TestWith(['2026-05-01', '2026-05-31', '2026-04-01', '2026-04-20'])]
    #[TestWith(['2026-04-01', '2026-06-30', '2026-01-01', '2026-02-20'])]
    #[TestWith(['2026-05-11', '2026-05-30', '2026-04-21', '2026-04-30'])]
    public function test_which_days_a_period_is_compared_with(string $from, string $to, string $previousFrom, string $previousTo): void
    {
        // Late evening in UTC is already the 20th in India.
        $this->travelTo('2026-05-19 20:00:00');

        $this->assertSame([$previousFrom, $previousTo], Period::between($from, $to)->previous()->dates());
    }

    public function test_the_end_of_a_long_month_never_spills_over(): void
    {
        $this->travelTo('2026-03-30 08:00:00');

        $this->assertSame(['2026-02-01', '2026-02-28'], Period::between('2026-03-01', '2026-03-31')->previous()->dates());
    }

    public function test_widening_to_six_months(): void
    {
        $this->assertSame(['2025-11', '2025-12', '2026-01', '2026-02', '2026-03', '2026-04'], Period::between('2026-04-01', '2026-04-30')->widenedToMonths()->monthNames());
        $this->assertCount(12, Period::between('2025-01-01', '2025-12-31')->widenedToMonths()->monthNames());
    }
}
