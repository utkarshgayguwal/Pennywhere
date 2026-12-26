<?php

namespace App\Services\Loans;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;

/**
 * Pays a loan back month by month, the way a bank counts: interest on what is still owed, and the rest of the EMI lowers it.
 */
class LoanSchedule
{
    /** 50 years. Longer means that the EMI hardly covers the interest. */
    private const int MOST_MONTHS = 600;

    /**
     * @param  BigDecimal  $monthly  what is paid each month
     * @return array{months: int, end: ?string, interest: string, paid: string, years: list<array{year: int, paid: string, interest: string, owed: string}>}|null null when it is never paid back
     */
    public function payBack(BigDecimal $owed, string $yearlyRate, BigDecimal $monthly, CarbonImmutable $lastDue, int $day): ?array
    {
        $zero = BigDecimal::of('0.00');
        $interest = $paid = $zero;
        $years = [];
        $date = $lastDue;
        $months = 0;

        while ($owed->isPositive()) {
            if (++$months > self::MOST_MONTHS) {
                return null;
            }

            $date = $this->nextDue($date, $day);
            $charged = $this->interest($owed, $yearlyRate);
            $payment = BigDecimal::min($monthly, $owed->plus($charged));
            $owed = $owed->plus($charged)->minus($payment);
            $interest = $interest->plus($charged);
            $paid = $paid->plus($payment);

            $year = $years[$date->year] ?? ['paid' => $zero, 'interest' => $zero];
            $years[$date->year] = ['paid' => $year['paid']->plus($payment), 'interest' => $year['interest']->plus($charged), 'owed' => $owed];
        }

        return [
            'months' => $months,
            'end' => $months === 0 ? null : $date->toDateString(),
            'interest' => (string) $interest,
            'paid' => (string) $paid,
            'years' => array_map(
                fn (int $year, array $sums) => ['year' => $year, ...array_map(fn (BigDecimal $sum) => (string) $sum, $sums)],
                array_keys($years),
                $years,
            ),
        ];
    }

    /** What is left on a day when every EMI since then was paid. */
    public function owedOn(CarbonImmutable $today, BigDecimal $owed, CarbonImmutable $owedOn, string $yearlyRate, BigDecimal $emi, int $day): BigDecimal
    {
        for ($date = $this->nextDue($owedOn, $day); $date <= $today && $owed->isPositive(); $date = $this->nextDue($date, $day)) {
            $withInterest = $owed->plus($this->interest($owed, $yearlyRate));
            $owed = $withInterest->minus(BigDecimal::min($emi, $withInterest));
        }

        return $owed;
    }

    /** The interest of one month. */
    public function interest(BigDecimal $owed, string $yearlyRate): BigDecimal
    {
        return $owed->multipliedBy($yearlyRate)->dividedBy(1200, 2, RoundingMode::HalfUp);
    }

    /** The first EMI after a day. An EMI on that day itself counts as paid. */
    public function nextDue(CarbonImmutable $after, int $day): CarbonImmutable
    {
        $inMonth = fn (CarbonImmutable $month) => $month->day(min($day, $month->daysInMonth));
        $due = $inMonth($after->startOfMonth());

        return $due > $after ? $due : $inMonth($after->startOfMonth()->addMonth());
    }
}
