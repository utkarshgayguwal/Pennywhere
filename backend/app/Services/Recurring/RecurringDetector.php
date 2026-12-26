<?php

namespace App\Services\Recurring;

use App\Enums\Frequency;
use App\Enums\RecurringKind;
use App\Models\BankTransaction;
use Brick\Math\BigDecimal;

/**
 * Finds payments to one shop or person that come back at a steady pace.
 */
class RecurringDetector
{
    /**
     * @param  list<BankTransaction>  $payments  to one shop or person, oldest first
     * @return list<array{frequency: Frequency, payments: list<BankTransaction>}>
     */
    public function find(array $payments, RecurringKind $kind): array
    {
        // Bills differ a little each time, so first look at all payments together.
        $frequency = $this->amountsAreClose($payments) ? $this->frequency($payments, $kind) : null;

        if ($frequency !== null) {
            return [['frequency' => $frequency, 'payments' => $payments]];
        }

        // One company can take two SIPs, or a shop can sell a subscription among other things.
        $sameAmount = [];

        foreach ($payments as $payment) {
            $sameAmount[$payment->amount][] = $payment;
        }

        $found = [];

        foreach ($sameAmount as $group) {
            $frequency = $this->frequency($group, $kind);

            if ($frequency !== null) {
                $found[] = ['frequency' => $frequency, 'payments' => $group];
            }
        }

        return $found;
    }

    /** @param list<BankTransaction> $payments */
    private function frequency(array $payments, RecurringKind $kind): ?Frequency
    {
        $gaps = [];

        for ($i = 1; $i < count($payments); $i++) {
            $gaps[] = (int) $payments[$i - 1]->transaction_date->diffInDays($payments[$i]->transaction_date);
        }

        if ($gaps === []) {
            return null;
        }

        return array_find(
            Frequency::cases(),
            fn (Frequency $frequency) => count($payments) >= $this->paymentsNeeded($frequency, $kind, $payments)
                && array_all($gaps, fn (int $gap) => $frequency->fits($gap)),
        );
    }

    /**
     * Two payments of the same amount are enough in a category where payments usually repeat. Anything else
     * needs a third, because two equal payments a month apart to a friend mean little.
     *
     * @param  list<BankTransaction>  $payments
     */
    private function paymentsNeeded(Frequency $frequency, RecurringKind $kind, array $payments): int
    {
        $isSameAmount = $payments[0]->amount === $payments[count($payments) - 1]->amount;

        return match (true) {
            $frequency === Frequency::Weekly => 4,
            in_array($frequency, [Frequency::Every28Days, Frequency::Every84Days], true) && $kind !== RecurringKind::Recharge => 3,
            $kind === RecurringKind::Bill, $kind !== RecurringKind::Other && $isSameAmount => 2,
            default => 3,
        };
    }

    /** @param list<BankTransaction> $payments */
    private function amountsAreClose(array $payments): bool
    {
        for ($i = 1; $i < count($payments); $i++) {
            if (! self::isClose($payments[$i - 1]->amount, $payments[$i]->amount)) {
                return false;
            }
        }

        return true;
    }

    /** Whether one amount is at most half as much again as the other. */
    public static function isClose(string $a, string $b): bool
    {
        $low = BigDecimal::min($a, $b);
        $high = BigDecimal::max($a, $b);

        return $high->isLessThanOrEqualTo($low->multipliedBy('1.5'));
    }
}
