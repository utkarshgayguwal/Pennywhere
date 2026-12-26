<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\Reports\Period;
use App\Services\Transactions\TransactionService;

/**
 * Transactions without a category. The numbers come from the transaction list, so they match it when it is opened.
 */
class NeedsReviewWidget implements Widget
{
    public function __construct(private readonly TransactionService $transactions) {}

    public function data(User $user, Period $period): array
    {
        [$from, $to] = $period->dates();
        $filters = ['needs_review' => true, 'from' => $from, 'to' => $to];

        return ['count' => $this->transactions->countFor($user, $filters), ...$this->transactions->totalsFor($user, $filters)];
    }
}
