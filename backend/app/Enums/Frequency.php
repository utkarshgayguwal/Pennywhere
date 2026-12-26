<?php

namespace App\Enums;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;

/**
 * How often a payment repeats. Phone recharges run for 28 or 84 days, which is not the same as one or three months.
 */
enum Frequency: string
{
    case Weekly = 'weekly';
    case Every28Days = 'every_28_days';
    case Monthly = 'monthly';
    case Every84Days = 'every_84_days';
    case Quarterly = 'quarterly';
    case HalfYearly = 'half_yearly';
    case Yearly = 'yearly';

    /** The date a number of payments later, or earlier when it is negative. */
    public function step(CarbonImmutable $date, int $count): CarbonImmutable
    {
        return $this->days() !== null
            ? $date->addDays($this->days() * $count)
            : $date->addMonthsNoOverflow($this->months() * $count);
    }

    /** How many days early or late a payment can be, because of weekends, holidays or a late user. */
    public function tolerance(): int
    {
        return match ($this) {
            self::Weekly => 1,
            self::Every28Days => 3,
            self::Monthly, self::Every84Days => 6,
            self::Quarterly => 10,
            self::HalfYearly, self::Yearly => 15,
        };
    }

    /** Whether two payments this many days apart can be one after the other. */
    public function fits(int $days): bool
    {
        [$least, $most] = match ($this) {
            self::Weekly => [6, 8],
            self::Every28Days => [27, 29],
            self::Monthly => [26, 36],
            self::Every84Days => [82, 86],
            self::Quarterly => [84, 100],
            self::HalfYearly => [170, 195],
            self::Yearly => [350, 380],
        };

        return $days >= $least && $days <= $most;
    }

    /** What a payment comes to for an average month, so that yearly and weekly ones can be added up. */
    public function perMonth(BigDecimal $amount): BigDecimal
    {
        return $this->days() !== null
            ? $amount->multipliedBy(365)->dividedBy($this->days() * 12, 2, RoundingMode::HalfUp)
            : $amount->dividedBy($this->months(), 2, RoundingMode::HalfUp);
    }

    private function days(): ?int
    {
        return match ($this) {
            self::Weekly => 7,
            self::Every28Days => 28,
            self::Every84Days => 84,
            default => null,
        };
    }

    private function months(): int
    {
        return match ($this) {
            self::Quarterly => 3,
            self::HalfYearly => 6,
            self::Yearly => 12,
            default => 1,
        };
    }
}
