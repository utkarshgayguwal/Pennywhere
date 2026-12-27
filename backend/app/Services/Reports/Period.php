<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

/**
 * A range of days, both ends included.
 */
final readonly class Period
{
    /** Statements are from Indian banks, so "today" is the day in India. */
    private const string TIMEZONE = 'Asia/Kolkata';

    private function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    public static function between(string $from, string $to): self
    {
        return new self(CarbonImmutable::parse($from), CarbonImmutable::parse($to));
    }

    /** One calendar month, such as "2026-04". */
    public static function month(string $month): self
    {
        $first = CarbonImmutable::parse("{$month}-01");

        return new self($first, $first->endOfMonth()->startOfDay());
    }

    /** All records, for a question that names no period. */
    public static function always(): self
    {
        return self::between('1900-01-01', '2999-12-31');
    }

    public static function until(string $from): self
    {
        return new self(CarbonImmutable::parse($from), self::today());
    }

    public function hasEnded(): bool
    {
        return $this->to < self::today();
    }

    /** Such as "April 2026". For a single month. */
    public function name(): string
    {
        return $this->from->format('F Y');
    }

    /**
     * What to compare with. Whole months are compared with the same number of months before, anything
     * else with the same number of days. While a period is still running, only as much of the one before
     * is used, so that 10 days are not compared with a full month.
     */
    public function previous(): self
    {
        $today = self::today();
        $isRunning = $today >= $this->from && $today < $this->to;
        $dayBefore = $this->from->subDay();

        if ($this->isWholeMonths()) {
            $months = $this->months();
            $end = $isRunning ? $today->subMonthsNoOverflow($months)->min($dayBefore) : $dayBefore;

            return new self($this->from->subMonthsNoOverflow($months), $end);
        }

        $start = $this->from->subDays($this->days());

        return new self($start, $isRunning ? $start->addDays((int) $this->from->diffInDays($today)) : $dayBefore);
    }

    /** The days from today on, for what is still to come. */
    public static function comingDays(int $days): self
    {
        $today = self::today();

        return new self($today, $today->addDays($days));
    }

    /** From the first of January to the last day of this period. */
    public function yearToEnd(): self
    {
        return new self($this->to->startOfYear(), $this->to);
    }

    /** Today and the days after it, or null when today is not in this period. */
    public function daysLeft(): ?int
    {
        $today = self::today();

        return $today < $this->from || $today > $this->to ? null : (int) $today->diffInDays($this->to) + 1;
    }

    /** The whole months just before this one, but none from before the given day's month. Null when there is none. */
    public function monthsBefore(int $count, string $since): ?self
    {
        $from = $this->from->subMonths($count)->max(CarbonImmutable::parse($since)->startOfMonth());

        return $from < $this->from ? new self($from, $this->from->subDay()) : null;
    }

    /** At least six months, up to the month this period ends in, so that a chart has something to compare. */
    public function widenedToMonths(int $atLeast = 6): self
    {
        $to = $this->to->endOfMonth()->startOfDay();
        $from = $this->from->startOfMonth()->min($to->startOfMonth()->subMonths($atLeast - 1));

        return new self($from, $to);
    }

    /** @return list<string> such as "2026-04" */
    public function monthNames(): array
    {
        $names = [];

        for ($month = $this->from->startOfMonth(); $month <= $this->to; $month = $month->addMonth()) {
            $names[] = $month->format('Y-m');
        }

        return $names;
    }

    /** @return array{string, string} */
    public function dates(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(self::TIMEZONE)->toDateString());
    }

    private function isWholeMonths(): bool
    {
        return $this->from->day === 1 && $this->to->isLastOfMonth();
    }

    private function months(): int
    {
        return count($this->monthNames());
    }

    private function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }
}
