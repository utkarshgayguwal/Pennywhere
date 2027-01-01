<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\ForecastTotals;
use App\Models\PlannedAmount;
use Tests\Support\AsksMoneyTools;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class ForecastTotalsTest extends TestCase
{
    use AsksMoneyTools, ImportsStatements, MakesPayments;

    public function test_it_shows_the_coming_months_without_the_names_of_plans(): void
    {
        $account = $this->sbiAccount($this->user);
        $this->pay($account, 'Secret Shop', 'Groceries', '1000.00', ['2026-02-27', '2026-03-28', '2026-04-28']);
        PlannedAmount::create(['user_id' => $this->user->id, 'name' => 'Secret plan', 'direction' => 'out', 'amount' => '500.00', 'month' => '2026-06-01', 'is_monthly' => false]);

        $this->ask(ForecastTotals::class, ['months' => 3])->assertOk()->assertDontSee('Secret')->assertSee([
            '"problem":null', '"in_banks_now":"-3000.00"', '"runs_out":"2026-05"',
            '{"month":"2026-06","in":"0.00","recurring":"0.00","other":"1500.00","end":"-5500.00"}',
        ]);
    }

    public function test_it_says_why_there_is_none(): void
    {
        $this->ask(ForecastTotals::class, ['months' => 6])->assertOk()->assertSee(['"problem":"no_records"', '"months":[]']);
        $this->ask(ForecastTotals::class, ['months' => 5])->assertHasErrors();
    }
}
