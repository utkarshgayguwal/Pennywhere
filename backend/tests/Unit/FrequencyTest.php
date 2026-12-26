<?php

namespace Tests\Unit;

use App\Enums\Frequency;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class FrequencyTest extends TestCase
{
    #[TestWith([Frequency::Monthly, 1, '2026-02-28'])]
    #[TestWith([Frequency::Monthly, 2, '2026-03-31'])]
    #[TestWith([Frequency::Monthly, -1, '2025-12-31'])]
    #[TestWith([Frequency::Every28Days, 1, '2026-02-28'])]
    #[TestWith([Frequency::Yearly, 1, '2027-01-31'])]
    public function test_the_next_date(Frequency $frequency, int $count, string $expected): void
    {
        $this->assertSame($expected, $frequency->step(CarbonImmutable::parse('2026-01-31'), $count)->toDateString());
    }

    #[TestWith([Frequency::Monthly, '100.00'])]
    #[TestWith([Frequency::Yearly, '8.33'])]
    #[TestWith([Frequency::Quarterly, '33.33'])]
    #[TestWith([Frequency::Weekly, '434.52'])]
    #[TestWith([Frequency::Every28Days, '108.63'])]
    public function test_the_amount_for_an_average_month(Frequency $frequency, string $expected): void
    {
        $this->assertSame($expected, (string) $frequency->perMonth(BigDecimal::of('100.00')));
    }
}
