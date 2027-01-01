<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\NetWorthTotals;
use App\Services\People\PeopleService;
use Tests\Support\AsksMoneyTools;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class NetWorthTotalsTest extends TestCase
{
    use AsksMoneyTools, ImportsStatements, MakesPayments;

    public function test_it_adds_up_what_is_owned_and_owed_without_naming_people(): void
    {
        $people = app(PeopleService::class);
        $people->create($this->user, 'Secret Friend', '300.00');
        $people->create($this->user, 'Secret Cousin', '-120.00');
        $this->pay($this->sbiAccount($this->user), 'Secret Shop', 'Stocks', '5000.00', ['2026-04-05']);

        $this->ask(NetWorthTotals::class)->assertOk()->assertDontSee('Secret')->assertSee([
            '"owed_by_people":"300.00"', '"owed_to_people":"120.00"', '"in_banks":"-5000.00"', '"net_worth":"180.00"',
            '"amount":"5000.00"', '"months":[{"month":"2026-04"',
        ]);
    }

    public function test_it_ignores_other_users(): void
    {
        $other = $this->registeredUser();
        $this->move('2026-04-02', '777.00', 'Salary', 'Cash', $other);

        $this->ask(NetWorthTotals::class)->assertOk()->assertDontSee('777.00')->assertSee('"net_worth":"0.00"');
    }
}
