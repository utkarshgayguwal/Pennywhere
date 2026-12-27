<?php

namespace Tests\Unit;

use App\Services\Questions\PeriodReader;
use App\Services\Questions\Words;
use App\Services\Reports\Period;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PeriodReaderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-06-15 12:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** @return array<string, array{string, string, string}> */
    public static function periods(): array
    {
        return [
            'today' => ['today', '2026-06-15', '2026-06-15'],
            'yesterday' => ['yesterday', '2026-06-14', '2026-06-14'],
            'this week' => ['this week', '2026-06-15', '2026-06-21'],
            'last week' => ['last week', '2026-06-08', '2026-06-14'],
            'this month' => ['this month', '2026-06-01', '2026-06-30'],
            'last month' => ['last month', '2026-05-01', '2026-05-31'],
            'this quarter' => ['this quarter', '2026-04-01', '2026-06-30'],
            'last year' => ['last year', '2025-01-01', '2025-12-31'],
            'this financial year' => ['this financial year', '2026-04-01', '2027-03-31'],
            'last financial year' => ['last financial year', '2025-04-01', '2026-03-31'],
            'days end today' => ['in the last 30 days', '2026-05-17', '2026-06-15'],
            'months end before this one' => ['last three months', '2026-03-01', '2026-05-31'],
            'last 2 weeks' => ['last 2 weeks', '2026-06-01', '2026-06-14'],
            'a month of this year' => ['in march', '2026-03-01', '2026-03-31'],
            'a month still to come is last year\'s' => ['in Sept', '2025-09-01', '2025-09-30'],
            'may is a month' => ['in May', '2026-05-01', '2026-05-31'],
            'a month with a year' => ['Feb 2024', '2024-02-01', '2024-02-29'],
            'a year' => ['in 2025', '2025-01-01', '2025-12-31'],
            'a range' => ['January to March', '2026-01-01', '2026-03-31'],
            'a range with one year' => ['from Nov to Feb 2026', '2025-11-01', '2026-02-28'],
            'a range with the year first' => ['nov 2024 to feb', '2024-11-01', '2025-02-28'],
            'a range over new year' => ['nov to feb', '2025-11-01', '2026-02-28'],
            'between' => ['between march and may', '2026-03-01', '2026-05-31'],
            'days' => ['12/05/2026 to 20-05-2026', '2026-05-12', '2026-05-20'],
            'written days' => ['from 1 march to 5th march', '2026-03-01', '2026-03-05'],
            'month first' => ['on March 5', '2026-03-05', '2026-03-05'],
            'since' => ['since april', '2026-04-01', '2026-06-15'],
        ];
    }

    #[DataProvider('periods')]
    public function test_periods(string $words, string $from, string $to): void
    {
        [$periods] = (new PeriodReader)->read(Words::of($words), withRanges: true);

        $this->assertSame([[$from, $to]], array_map(fn (Period $period) => $period->dates(), $periods));
    }

    public function test_words_about_something_else_are_left(): void
    {
        $this->assertSame([[], ['food', '31/02/2026', 'marching', 'maybe']], (new PeriodReader)->read(Words::of('food 31/02/2026 marching maybe'), withRanges: true));
        $this->assertCount(2, (new PeriodReader)->read(Words::of('march to april'), withRanges: false)[0]);
    }
}
