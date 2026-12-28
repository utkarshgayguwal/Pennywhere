<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\LoanTotals;
use Tests\Support\AsksMoneyTools;
use Tests\TestCase;

class LoanTotalsTest extends TestCase
{
    use AsksMoneyTools;

    public function test_it_shows_what_is_owed_and_when_it_ends(): void
    {
        $id = $this->actingAs($this->user)->postJson('/api/loans', ['name' => 'Bike', 'owed_amount' => '10000', 'owed_on' => '2026-05-10', 'yearly_rate' => '12', 'emi' => '5000', 'emi_day' => 5])
            ->assertCreated()->json('data.id');

        $this->ask(LoanTotals::class)->assertOk()->assertStructuredContent([
            'total_owed' => '10000.00', 'monthly_emis' => '5000.00',
            'loans' => [[
                'id' => $id, 'name' => 'Bike', 'yearly_rate' => '12.000', 'emi' => '5000.00', 'owed' => '10000.00', 'next_due' => '2026-06-05', 'next_interest' => '100.00',
                'months_left' => 3, 'ends_on' => '2026-08-05', 'interest_left' => '152.51',
            ]],
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);

        $this->user = $this->registeredUser();
        $this->ask(LoanTotals::class)->assertOk()->assertSee('"loans":[]');
    }
}
