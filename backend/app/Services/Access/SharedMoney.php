<?php

namespace App\Services\Access;

use App\Enums\CategoryKind;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Reports\CategoryReport;
use App\Services\Reports\Period;
use App\Services\Transactions\TransactionService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

/**
 * What an admin gets to see of a user who allowed it. Call AccessService::open() first.
 */
class SharedMoney
{
    public function __construct(private readonly CategoryReport $report, private readonly TransactionService $transactions) {}

    /** @return array<string, mixed> earned, spent and invested by month, and the spending by category */
    public function totals(User $user, Period $period): array
    {
        $sums = fn (array $report) => Arr::only($report, ['amounts', 'total']);
        $spent = $this->report->show($user, $period, CategoryKind::Expense);

        return [
            'months' => $spent['months'],
            'earned' => $sums($this->report->show($user, $period, CategoryKind::Income)),
            'spent' => $sums($spent),
            'invested' => $sums($this->report->show($user, $period, CategoryKind::Investment)),
            'categories' => array_map(fn (array $category) => ['name' => $category['name'], ...$sums($category)], $spent['categories']),
        ];
    }

    /** @return LengthAwarePaginator<int, BankTransaction|JournalEntry> Only for SharedTransactionResource, which leaves the bank's text out. */
    public function transactions(User $user, Period $period): LengthAwarePaginator
    {
        [$from, $to] = $period->dates();

        return $this->transactions->listFor($user, ['from' => $from, 'to' => $to]);
    }
}
