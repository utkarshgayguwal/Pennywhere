<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\RecordsStatus;
use App\Services\Ledger\MonthCloseService;
use App\Services\Reports\Period;
use Tests\Support\AsksMoneyTools;
use Tests\TestCase;

class RecordsStatusTest extends TestCase
{
    use AsksMoneyTools;

    public function test_it_shows_how_complete_the_records_are(): void
    {
        $this->move('2026-02-05', '100.00', 'Cash', 'Groceries');
        app(MonthCloseService::class)->close($this->user, Period::month('2026-02'));

        $this->ask(RecordsStatus::class)->assertOk()->assertStructuredContent([
            'first_month' => '2026-02', 'payments_to_review' => 0, 'statements_waiting' => 0, 'closed_months' => 1, 'months_to_close' => ['2026-04', '2026-03'],
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);

        $this->user = $this->registeredUser();
        $this->ask(RecordsStatus::class)->assertOk()->assertSee(['"first_month":null', '"months_to_close":[]']);
    }
}
