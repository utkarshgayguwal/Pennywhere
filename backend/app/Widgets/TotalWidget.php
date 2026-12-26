<?php

namespace App\Widgets;

use App\Enums\CategoryKind;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;

/**
 * One total, compared with the period before. Spent, earned and invested only differ in what they add up.
 */
abstract class TotalWidget implements Widget
{
    public function __construct(private readonly LedgerTotals $totals) {}

    abstract protected function kind(): CategoryKind;

    public function data(User $user, Period $period): array
    {
        $previous = $period->previous();
        $amount = $this->totals->total($user, $period, $this->kind());
        $before = $this->totals->total($user, $previous, $this->kind());
        [$from, $to] = $previous->dates();

        return [
            'amount' => (string) $amount,
            'previous' => ['amount' => (string) $before, 'from' => $from, 'to' => $to],
            'change' => (string) $amount->minus($before),
        ];
    }
}
