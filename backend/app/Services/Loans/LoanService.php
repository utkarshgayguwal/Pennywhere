<?php

namespace App\Services\Loans;

use App\Models\Loan;
use App\Models\User;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;

/**
 * What is still owed on each loan, when it ends, and what paying extra changes. It assumes that every EMI is paid on time
 * and that the rate stays the same.
 */
class LoanService
{
    public function __construct(private readonly LoanSchedule $schedule) {}

    /** @return array{total: string, monthly: string, loans: list<array<string, mixed>>} */
    public function show(User $user): array
    {
        $loans = Loan::where('user_id', $user->id)->orderBy('id')->get()->map($this->describe(...));
        $open = $loans->where('owed', '!=', '0.00');
        $sum = fn (string $key) => (string) $open->reduce(fn (BigDecimal $sum, array $loan) => $sum->plus($loan[$key]), BigDecimal::of('0.00'));

        // Loans that are paid back come last.
        return ['total' => $sum('owed'), 'monthly' => $sum('emi'), 'loans' => $open->concat($loans->where('owed', '0.00'))->values()->all()];
    }

    /**
     * @param  string  $extra  on top of every EMI
     * @param  string  $once  paid today, before the next EMI
     * @return array<string, mixed>
     */
    public function plan(Loan $loan, string $extra, string $once): array
    {
        $owed = $this->owed($loan);
        $now = $this->payBack($loan, $owed, BigDecimal::of($loan->emi));
        $once = BigDecimal::min($once, $owed);
        $with = $this->payBack($loan, $owed->minus($once), BigDecimal::of($loan->emi)->plus($extra));

        return [
            'once' => (string) $once->toScale(2),
            ...$with,
            'months_saved' => $now['months'] - $with['months'],
            'interest_saved' => (string) BigDecimal::of($now['interest'])->minus($with['interest']),
        ];
    }

    /** @return array<string, mixed> */
    private function describe(Loan $loan): array
    {
        $owed = $this->owed($loan);

        return [
            ...$loan->only('id', 'name', 'owed_amount', 'yearly_rate', 'emi', 'emi_day'),
            'owed_on' => $loan->owed_on->toDateString(),
            'owed' => (string) $owed,
            'next_due' => $owed->isZero() ? null : $this->schedule->nextDue(Period::today(), $loan->emi_day)->toDateString(),
            // How much of the next EMI only pays for borrowing.
            'next_interest' => (string) $this->schedule->interest($owed, $loan->yearly_rate),
            'plan' => $this->payBack($loan, $owed, BigDecimal::of($loan->emi)),
        ];
    }

    private function owed(Loan $loan): BigDecimal
    {
        return $this->schedule->owedOn(Period::today(), BigDecimal::of($loan->owed_amount), $loan->owed_on->toImmutable(), $loan->yearly_rate, BigDecimal::of($loan->emi), $loan->emi_day);
    }

    /** @return array<string, mixed> SaveLoanRequest makes sure that it ends */
    private function payBack(Loan $loan, BigDecimal $owed, BigDecimal $monthly): array
    {
        return $this->schedule->payBack($owed, $loan->yearly_rate, $monthly, Period::today(), $loan->emi_day);
    }
}
