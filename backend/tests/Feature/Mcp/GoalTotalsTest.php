<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\GoalTotals;
use Tests\Support\AsksMoneyTools;
use Tests\TestCase;

class GoalTotalsTest extends TestCase
{
    use AsksMoneyTools;

    public function test_it_shows_how_far_each_goal_is(): void
    {
        $cash = $this->user->ledgerAccounts()->where('name', 'Cash')->sole();
        $this->move('2026-04-05', '25000.00', 'Salary', 'Cash');
        $this->move('2026-05-01', '25000.00', 'Salary', 'Cash');
        $this->actingAs($this->user)->postJson('/api/goals', ['name' => 'Laptop', 'ledger_account_id' => $cash->id, 'target_amount' => '100000', 'target_date' => null, 'counts_all' => true])->assertCreated();

        $this->ask(GoalTotals::class)->assertOk()->assertStructuredContent([
            'goals' => [[
                'name' => 'Laptop', 'target_amount' => '100000.00', 'target_date' => null, 'saved' => '50000.00', 'left' => '50000.00', 'saved_percent' => 50,
                'needed_per_month' => null, 'usual_per_month' => '25000.00', 'expected_month' => '2026-07', 'status' => 'open',
            ]],
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);

        $this->user = $this->registeredUser();
        $this->ask(GoalTotals::class)->assertOk()->assertSee('"goals":[]');
    }
}
