<?php

namespace Tests\Feature\NetWorth;

use App\Enums\EntrySource;
use App\Models\AccountValuation;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class NetWorthTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-21 12:00:00');
        $this->user = $this->registeredUser();
        $this->actingAs($this->user);
    }

    private function account(string $name): LedgerAccount
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole();
    }

    private function move(string $date, string $amount, string $from, string $to): void
    {
        app(LedgerService::class)->move($this->user, $date, 'Sample', EntrySource::Import, $this->account($to), $this->account($from), BigDecimal::of($amount));
    }

    private function value(string $account, string $amount, string $date): TestResponse
    {
        return $this->putJson("/api/net-worth/accounts/{$this->account($account)->id}", ['amount' => $amount, 'date' => $date]);
    }

    /** @return array<string, string> month => one of its totals */
    private function months(string $total = 'net_worth'): array
    {
        return array_column($this->getJson('/api/net-worth')->assertOk()->json('data.months'), $total, 'month');
    }

    /** @return array<string, mixed> */
    private function shown(string $account): array
    {
        return collect($this->getJson('/api/net-worth')->assertOk()->json('data.accounts'))->firstWhere('name', $account);
    }

    public function test_without_records_there_is_nothing_to_show(): void
    {
        $this->getJson('/api/net-worth')->assertOk()->assertJson(['data' => ['net_worth' => '0.00', 'months' => [], 'change' => null]]);
        $this->assertNull(collect($this->getJson('/api/net-worth')->json('data.accounts'))->firstWhere('name', 'Bank accounts'));
    }

    public function test_it_adds_up_the_ledger_at_the_end_of_each_month(): void
    {
        $this->move('2026-04-10', '50000.00', 'Salary', 'Cash');
        $this->move('2026-05-10', '20000.00', 'Cash', 'Stocks');
        $this->move('2026-05-31', '5000.50', 'Cash', 'Rent');
        $this->move('2026-06-21', '1000.00', 'Cash', 'Travel');

        // An investment moves money, spending takes it away.
        $this->assertSame(['2026-04' => '50000.00', '2026-05' => '44999.50', '2026-06' => '43999.50'], $this->months());
        $this->getJson('/api/net-worth')->assertJson(['data' => ['date' => '2026-06-21', 'net_worth' => '43999.50', 'owned' => '43999.50', 'owed' => '0.00', 'change' => ['since' => '2026-05-31', 'amount' => '-1000.00']]]);
        $this->assertSame('20000.00', $this->shown('Stocks')['amount']);
    }

    public function test_the_opening_balance_of_a_bank_counts_before_its_statements_too(): void
    {
        $this->move('2026-02-10', '100.00', 'Salary', 'Cash');
        $account = $this->sbiAccount($this->user);
        $import = $this->import($account, $this->aprilRows());
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        // The statement starts with 10,000 and ends with 55,750. The 4,000 from the ATM is in cash.
        $months = $this->months();
        $this->assertSame(['10100.00', '10100.00', '59850.00'], [$months['2026-02'], $months['2026-03'], $months['2026-04']]);
        $this->assertSame(['55750.00', true, false], array_values(collect($this->shown($account->fresh()->ledgerAccount->load('parent')->fullName()))->only('amount', 'is_bank', 'needs_value')->sortKeys()->all()));
    }

    public function test_a_value_moves_along_with_later_and_earlier_payments(): void
    {
        $this->move('2026-03-10', '9000.00', 'Salary', 'Cash');
        foreach (['2026-04-05', '2026-05-05', '2026-06-05'] as $day) {
            $this->move($day, '1000.00', 'Cash', 'Mutual funds');
        }
        $this->value('Mutual funds', '12500', '2026-05-20')->assertOk();

        // 12,500 in May, 1,000 less before the SIP of May, 1,000 more after the one of June.
        $cash = ['2026-03' => 9000, '2026-04' => 8000, '2026-05' => 7000, '2026-06' => 6000];
        $funds = ['2026-03' => 10500, '2026-04' => 11500, '2026-05' => 12500, '2026-06' => 13500];
        $this->assertEquals(array_map(fn (int $a, int $b) => ($a + $b).'.00', $cash, $funds), array_values($this->months()));

        $this->value('Mutual funds', '14000.25', '2026-06-20')->assertOk();
        $this->assertSame('14000.25', $this->shown('Mutual funds')['amount']);
        $this->assertSame('19500.00', $this->months()['2026-05']);

        // The same day again corrects it. Newest first.
        $this->value('Mutual funds', '15000', '2026-06-20')->assertOk();
        $values = $this->shown('Mutual funds')['values'];
        $this->assertSame([['2026-06-20', '15000.00'], ['2026-05-20', '12500.00']], array_map(fn (array $value) => [$value['valued_on'], $value['amount']], $values));
        $this->deleteJson("/api/net-worth/values/{$values[0]['id']}")->assertNoContent();
        $this->assertSame('13500.00', $this->shown('Mutual funds')['amount']);
    }

    public function test_a_loan_needs_what_is_still_owed(): void
    {
        $this->move('2026-05-01', '30000.00', 'Salary', 'Cash');
        $this->move('2026-05-05', '5000.00', 'Cash', 'Loans');

        // Only the payment is known, so nothing can be said about the loan yet.
        $loan = $this->shown('Loans');
        $this->assertSame([true, '0.00', 'liability'], [$loan['needs_value'], $loan['amount'], $loan['type']]);

        $this->value('Loans', '100000', '2026-05-31')->assertOk();
        $this->move('2026-06-05', '5000.00', 'Cash', 'Loans');
        $this->assertSame([false, '95000.00'], [$this->shown('Loans')['needs_value'], $this->shown('Loans')['amount']]);
        $this->getJson('/api/net-worth')->assertJson(['data' => ['owned' => '20000.00', 'owed' => '95000.00', 'net_worth' => '-75000.00']]);
    }

    public function test_values_change_no_spending_and_closed_months_allow_them(): void
    {
        $this->move('2026-04-10', '500.00', 'Salary', 'Cash');
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $this->value('Stocks', '700', '2026-04-15')->assertOk();
        $this->assertSame('1200.00', $this->months()['2026-04']);
        $this->getJson('/api/ledger/trial-balance?date=2026-04-30')->assertJsonPath('data.total_debit', '500.00');
    }

    public function test_the_chart_goes_back_two_years_at_most(): void
    {
        $this->value('Stocks', '700', '2020-01-15')->assertOk();
        $months = $this->months();
        $this->assertCount(24, $months);
        $this->assertSame('2024-07', array_key_first($months));
    }

    public function test_merging_adds_the_values_together(): void
    {
        $this->move('2026-04-01', '1000.00', 'Salary', 'Stocks');
        $this->move('2026-05-10', '300.00', 'Salary', 'Mutual funds');
        $this->value('Stocks', '1500', '2026-05-01')->assertOk();
        $this->value('Mutual funds', '400', '2026-05-20')->assertOk();
        $before = $this->months();

        $this->postJson("/api/categories/{$this->account('Stocks')->id}/merge", ['into_id' => $this->account('Mutual funds')->id])->assertOk();
        $this->assertSame('1900.00', $this->shown('Mutual funds')['amount']);
        $this->assertSame($before, $this->months());
    }

    public function test_a_category_with_a_value_is_not_deleted(): void
    {
        $this->value('Stocks', '700', '2026-06-01')->assertOk();
        $this->deleteJson("/api/categories/{$this->account('Stocks')->id}")->assertConflict();
        $this->postJson("/api/categories/{$this->account('Stocks')->id}/archive")->assertOk();
        $this->assertSame('700.00', $this->shown('Stocks')['amount']);
    }

    public function test_wrong_values_and_other_users_are_refused(): void
    {
        $this->value('Stocks', '-1', '2026-06-01')->assertJsonValidationErrors('amount');
        $this->value('Stocks', '1.234', '2026-06-01')->assertJsonValidationErrors('amount');
        $this->value('Stocks', '1', '2026-06-22')->assertJsonValidationErrors('date');
        $this->value('Rent', '1', '2026-06-01')->assertJsonValidationErrors('account_id');
        $this->value('Bank accounts', '1', '2026-06-01')->assertJsonValidationErrors('account_id');

        $this->value('Stocks', '700', '2026-06-01')->assertOk();
        $stocks = $this->account('Stocks')->id;
        $this->actingAs($this->registeredUser());
        $this->getJson('/api/net-worth')->assertJsonPath('data.net_worth', '0.00');
        $this->putJson("/api/net-worth/accounts/{$stocks}", ['amount' => '1', 'date' => '2026-06-01'])->assertNotFound();
        $this->deleteJson('/api/net-worth/values/'.AccountValuation::sole()->id)->assertNotFound();
    }

    public function test_the_dashboard_block_is_always_as_of_today(): void
    {
        $this->move('2026-05-05', '1000', 'Salary', 'Cash');
        $this->move('2026-06-05', '250', 'Cash', 'Groceries');

        $this->getJson('/api/dashboard/widgets/net_worth?from=2026-01-01&to=2026-01-31')
            ->assertOk()
            ->assertJsonPath('data.net_worth', '750.00')
            ->assertJsonPath('data.change', ['since' => '2026-05-31', 'amount' => '-250.00'])
            ->assertJsonPath('data.months.*.month', ['2026-05', '2026-06'])
            ->assertJsonMissingPath('data.accounts');
    }
}
