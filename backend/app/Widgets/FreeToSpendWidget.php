<?php

namespace App\Widgets;

use App\Enums\CategoryKind;
use App\Models\User;
use App\Services\Recurring\RecurringSchedule;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;

/**
 * Income, less what was spent, invested, paid back on loans and lent to people, less the recurring payments still to come.
 * Investments are taken off although they are not spending: that money is no longer there to spend.
 */
class FreeToSpendWidget implements Widget
{
    public function __construct(private readonly LedgerTotals $totals, private readonly RecurringSchedule $schedule) {}

    public function data(User $user, Period $period): array
    {
        $earned = $this->totals->total($user, $period, CategoryKind::Income);
        $spent = $this->totals->total($user, $period, CategoryKind::Expense);
        $invested = $this->totals->total($user, $period, CategoryKind::Investment);
        $loans = $this->totals->loanPayments($user, $period);
        $lent = $this->totals->lent($user, $period);
        $due = array_reduce(
            $this->schedule->due($this->schedule->activeItems($user), $period),
            fn (BigDecimal $sum, array $payment) => $sum->plus($payment['amount']),
            BigDecimal::of('0.00'),
        );

        return [
            'amount' => (string) $earned->minus($spent)->minus($invested)->minus($loans)->minus($lent)->minus($due),
            'earned' => (string) $earned,
            'spent' => (string) $spent,
            'invested' => (string) $invested,
            'loans' => (string) $loans,
            // Below zero when more came from people than went to them.
            'lent' => (string) $lent,
            'still_due' => (string) $due,
        ];
    }
}
