<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\LoanExtra;
use App\Models\Loan;
use Tests\Support\AsksMoneyTools;
use Tests\TestCase;

class LoanExtraTest extends TestCase
{
    use AsksMoneyTools;

    private function loan(): Loan
    {
        return Loan::create(['user_id' => $this->user->id, 'name' => 'Bike', 'owed_amount' => '10000', 'owed_on' => '2026-05-10', 'yearly_rate' => '12', 'emi' => '5000', 'emi_day' => 5]);
    }

    public function test_it_shows_what_paying_more_saves(): void
    {
        $loan = $this->loan();

        // 100.00 of interest, then 46.00 on the 4,600.00 that are left.
        $this->ask(LoanExtra::class, ['loan_id' => $loan->id, 'extra' => '500'])->assertOk()->assertStructuredContent([
            'name' => 'Bike', 'extra_per_month' => '500', 'once' => '0.00', 'months_saved' => 1, 'interest_saved' => '6.51',
            'months_left' => 2, 'ends_on' => '2026-07-05', 'interest_left' => '146.00',
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);
        $this->ask(LoanExtra::class, ['loan_id' => $loan->id, 'once' => '99999.50'])->assertOk()->assertSee(['"once":"10000.00"', '"months_left":0']);
        $this->assertSame('10000.00', $loan->fresh()->owed_amount);
    }

    public function test_it_refuses_wrong_amounts_and_the_loan_of_someone_else(): void
    {
        $loan = $this->loan();

        foreach (['-1', '1.234', 'much'] as $extra) {
            $this->ask(LoanExtra::class, ['loan_id' => $loan->id, 'extra' => $extra])->assertHasErrors();
        }

        $this->user = $this->registeredUser();
        $this->ask(LoanExtra::class, ['loan_id' => $loan->id])->assertHasErrors(['There is no such loan.'])->assertDontSee('Bike');
    }
}
