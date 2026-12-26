<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\Loans\LoanService;
use App\Services\Reports\Period;

/**
 * What is still owed on the loans that are not paid back. Always as of today, whatever the period.
 */
class LoansWidget implements Widget
{
    public function __construct(private readonly LoanService $loans) {}

    public function data(User $user, Period $period): array
    {
        ['total' => $total, 'monthly' => $monthly, 'loans' => $loans] = $this->loans->show($user);
        $open = array_filter($loans, fn (array $loan) => $loan['owed'] !== '0.00');

        return ['total' => $total, 'monthly' => $monthly, 'items' => array_values(array_map(
            fn (array $loan) => ['id' => $loan['id'], 'name' => $loan['name'], 'owed' => $loan['owed'], 'end' => $loan['plan']['end']],
            $open,
        ))];
    }
}
