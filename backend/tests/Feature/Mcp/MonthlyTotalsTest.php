<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\MonthlyTotals;
use Tests\Support\AsksMoneyTools;
use Tests\TestCase;

class MonthlyTotalsTest extends TestCase
{
    use AsksMoneyTools;

    public function test_it_lists_months_and_their_average(): void
    {
        $this->move('2026-03-05', '1000.00', 'Salary', 'Cash');
        $this->move('2026-03-06', '200.00', 'Cash', 'Groceries');
        $this->move('2026-04-05', '1000.00', 'Salary', 'Cash');
        $this->move('2026-04-06', '401.01', 'Cash', 'Groceries');
        $this->move('2026-04-07', '100.00', 'Cash', 'Stocks');
        $this->move('2026-05-06', '50.00', 'Cash', 'Travel');

        // February is before the records and May is not over, so the average is of March and April.
        $this->ask(MonthlyTotals::class, ['from' => '2026-02', 'to' => '2026-05'])->assertOk()->assertStructuredContent([
            'from' => '2026-02', 'to' => '2026-05',
            'months' => [
                ['month' => '2026-02', 'earned' => '0.00', 'spent' => '0.00', 'invested' => '0.00'],
                ['month' => '2026-03', 'earned' => '1000.00', 'spent' => '200.00', 'invested' => '0.00'],
                ['month' => '2026-04', 'earned' => '1000.00', 'spent' => '401.01', 'invested' => '100.00'],
                ['month' => '2026-05', 'earned' => '0.00', 'spent' => '50.00', 'invested' => '0.00'],
            ],
            'total' => ['earned' => '2000.00', 'spent' => '651.01', 'invested' => '100.00'],
            'average' => ['months_counted' => 2, 'earned' => '1000.00', 'spent' => '300.51', 'invested' => '50.00'],
            'kept_percent' => '67.4',
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);
    }

    public function test_it_works_without_records_and_refuses_too_many_months(): void
    {
        $this->ask(MonthlyTotals::class, ['from' => '2026-04', 'to' => '2026-04'])->assertOk()->assertSee(['"average":null', '"kept_percent":null']);
        $this->ask(MonthlyTotals::class, ['from' => '2023-05', 'to' => '2026-04'])->assertOk();
        $this->ask(MonthlyTotals::class, ['from' => '2023-04', 'to' => '2026-04'])->assertHasErrors(['at most 36 months']);
        $this->ask(MonthlyTotals::class, ['from' => '2026-05', 'to' => '2026-04'])->assertHasErrors();
    }
}
