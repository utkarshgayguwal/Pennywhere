<?php

namespace Tests\Feature\Reconciliation;

use App\Models\BankAccount;
use App\Models\User;
use App\Services\Reconciliation\BankBalanceCheck;
use App\Services\Reports\Period;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class BankBalanceCheckTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
    }

    /** @param list<array{string, string, string, ?string, ?string, string}> $rows */
    private function confirmed(BankAccount $account, array $rows): void
    {
        $this->postJson("/api/imports/{$this->import($account, $rows)->id}/confirm")->assertOk();
    }

    /** @return array<string, mixed> */
    private function check(string $month, ?BankAccount $account = null): array
    {
        return collect(app(BankBalanceCheck::class)->at($this->user, Period::month($month)->to))->firstWhere('id', ($account ?? $this->account)->id) ?? [];
    }

    public function test_complete_statements_agree_at_every_month_end(): void
    {
        $this->confirmed($this->account, [
            ['20/04/2026', '20/04/2026', 'ATM CASH 1', '100.00', null, '900.00'],
            ['02/05/2026', '02/05/2026', 'ATM CASH 2', '50.00', null, '850.00'],
        ]);

        $this->assertSame([], $this->check('2026-03'));
        $this->assertSame(['900.00', '900.00', '0.00', []], array_values(array_intersect_key($this->check('2026-04'), array_flip(['ledger_balance', 'bank_balance', 'difference', 'gaps']))));
        $this->assertSame(['850.00', '0.00', '2026-05-02'], [$this->check('2026-06')['bank_balance'], $this->check('2026-06')['difference'], $this->check('2026-06')['last_row_date']]);
    }

    public function test_a_missing_statement_shows_as_a_difference_and_where(): void
    {
        $this->confirmed($this->account, [['20/04/2026', '20/04/2026', 'ATM CASH 1', '100.00', null, '900.00']]);
        $this->confirmed($this->account, [['10/06/2026', '10/06/2026', 'ATM CASH 2', '50.00', null, '550.00']]);

        $this->assertSame('0.00', $this->check('2026-05')['difference']);
        $june = $this->check('2026-06');
        $this->assertSame(['850.00', '550.00', '300.00'], [$june['ledger_balance'], $june['bank_balance'], $june['difference']]);
        $this->assertSame([['after' => '2026-04-20', 'before' => '2026-06-10', 'amount' => '-300.00']], $june['gaps']);

        $this->confirmed($this->account, [['15/05/2026', '15/05/2026', 'ATM CASH 3', '300.00', null, '600.00']]);
        $this->assertSame('0.00', $this->check('2026-06')['difference']);
    }

    public function test_a_row_that_counts_from_an_earlier_day_than_it_was_printed(): void
    {
        $this->confirmed($this->account, [
            ['29/04/2026', '29/04/2026', 'ATM CASH 1', '100.00', null, '900.00'],
            ['01/05/2026', '01/05/2026', 'ATM CASH 2', '50.00', null, '850.00'],
            ['30/04/2026', '02/05/2026', 'INTEREST', null, '5.00', '855.00'],
        ]);

        $this->assertSame(['905.00', '905.00', '0.00'], [$this->check('2026-04')['ledger_balance'], $this->check('2026-04')['bank_balance'], $this->check('2026-04')['difference']]);
        $this->assertSame('0.00', $this->check('2026-05')['difference']);
    }

    public function test_a_transfer_that_arrives_after_the_month_end_is_on_the_way(): void
    {
        $other = $this->sbiAccount($this->user);
        $this->confirmed($this->account, [['30/04/2026', '30/04/2026', 'WDL TFR UPI/DR/400000000009/ME/SBIN/me@ok/UPI', '10.00', null, '90.00']]);
        $this->confirmed($other, [
            ['05/04/2026', '05/04/2026', 'ATM CASH 1', '1.00', null, '10.00'],
            ['01/05/2026', '01/05/2026', 'DEP TFR UPI/CR/400000000009/ME/SBIN/me@ok/UPI', null, '10.00', '20.00'],
        ]);

        $april = $this->check('2026-04', $other);
        $this->assertSame(['20.00', '10.00', '10.00', '0.00'], [$april['ledger_balance'], $april['on_the_way'], $april['bank_balance'], $april['difference']]);
        $this->assertSame(['0.00', '0.00'], [$this->check('2026-05', $other)['on_the_way'], $this->check('2026-04')['difference']]);
    }
}
