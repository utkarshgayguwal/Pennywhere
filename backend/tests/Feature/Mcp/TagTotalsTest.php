<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\TagTotals;
use App\Models\BankTransaction;
use App\Services\Tags\TagService;
use Tests\Support\AsksMoneyTools;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class TagTotalsTest extends TestCase
{
    use AsksMoneyTools, ImportsStatements, MakesPayments;

    public function test_it_adds_up_each_tag(): void
    {
        $account = $this->sbiAccount($this->user);
        $this->pay($account, 'Secret Hotel', 'Travel', '4000.00', ['2026-04-05']);
        $this->pay($account, 'Secret Cafe', 'Eating out', '600.00', ['2026-04-06']);
        BankTransaction::all()->each(fn (BankTransaction $payment) => app(TagService::class)->setOnTransaction($payment, ['Goa trip']));

        $this->ask(TagTotals::class)->assertOk()->assertDontSee('Secret')->assertStructuredContent([
            'tags' => [[
                'name' => 'Goa trip', 'spent' => '4600.00', 'categories' => [['name' => 'Travel', 'amount' => '4000.00'], ['name' => 'Food', 'amount' => '600.00']],
                'first_month' => '2026-04', 'last_month' => '2026-04',
            ]],
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => '2026-04-06',
        ]);

        $this->user = $this->registeredUser();
        $this->ask(TagTotals::class)->assertOk()->assertSee('"tags":[]');
    }
}
