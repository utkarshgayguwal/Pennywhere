<?php

namespace Tests\Feature\Mcp;

use App\Enums\EntrySource;
use App\Enums\Frequency;
use App\Enums\RecurringKind;
use App\Enums\RecurringStatus;
use App\Enums\UserStatus;
use App\Mcp\Servers\PennywhereServer;
use App\Mcp\Tools\BudgetTotals;
use App\Mcp\Tools\CategoryTotals;
use App\Mcp\Tools\ComparePeriods;
use App\Mcp\Tools\PeriodTotals;
use App\Mcp\Tools\RecurringTotals;
use App\Models\BankAccount;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use App\Services\Reports\LedgerTotals;
use Brick\Math\BigDecimal;
use Laravel\Mcp\Server\Testing\TestResponse;
use ReflectionProperty;
use RuntimeException;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class MoneyToolsTest extends TestCase
{
    use MakesPayments;

    private const array APRIL = ['from' => '2026-04-01', 'to' => '2026-04-30'];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-05-10 12:00:00');
        $this->user = $this->registeredUser();
    }

    private function move(string $date, string $amount, string $from, string $to, ?User $user = null): void
    {
        $user ??= $this->user;
        $account = fn (string $name) => $user->ledgerAccounts()->where('name', $name)->sole();
        app(LedgerService::class)->move($user, $date, 'Sample', EntrySource::Import, $account($to), $account($from), BigDecimal::of($amount));
    }

    /**
     * @param  class-string  $tool
     * @param  array<string, string>  $input
     */
    private function ask(string $tool, array $input = []): TestResponse
    {
        return PennywhereServer::actingAs($this->user)->tool($tool, $input);
    }

    public function test_it_adds_up_a_period(): void
    {
        $this->move('2026-04-01', '50000.00', 'Salary', 'Cash');
        $this->move('2026-04-02', '1500.50', 'Cash', 'Groceries');
        $this->move('2026-04-03', '200.50', 'Groceries', 'Cash');
        $this->move('2026-04-04', '10000.00', 'Cash', 'Stocks');
        $this->move('2026-04-05', '3000.00', 'Cash', 'Loans');
        $this->move('2026-04-06', '700.00', 'Cash', 'Wallets');
        $this->move('2026-05-01', '100.00', 'Cash', 'Travel');

        $this->ask(PeriodTotals::class, self::APRIL)->assertOk()->assertStructuredContent([
            ...self::APRIL,
            'earned' => '50000.00', 'spent' => '1300.00', 'invested' => '10000.00', 'paid_on_loans' => '3000.00', 'lent_to_people' => '0.00', 'left_over' => '35700.00',
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);
    }

    public function test_it_lists_categories_and_their_sub_categories(): void
    {
        $this->move('2026-04-01', '50000.00', 'Salary', 'Cash');
        $this->move('2026-04-02', '900.00', 'Cash', 'Groceries');
        $this->move('2026-04-03', '1000.00', 'Cash', 'Eating out');
        $this->move('2026-04-04', '50.00', 'Cash', 'Food');

        $this->ask(CategoryTotals::class, self::APRIL)->assertOk()->assertStructuredContent([
            ...self::APRIL,
            'kind' => 'expense', 'total' => '1950.00',
            'categories' => [['name' => 'Food', 'total' => '1950.00', 'by_month' => ['2026-04' => '1950.00']]],
            'sub_categories' => [
                ['category' => 'Food', 'name' => 'Eating out', 'total' => '1000.00'],
                ['category' => 'Food', 'name' => 'Groceries', 'total' => '900.00'],
            ],
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);
        $this->ask(CategoryTotals::class, [...self::APRIL, 'kind' => 'income'])->assertOk()->assertSee('50000.00');
    }

    public function test_it_compares_two_periods(): void
    {
        $this->move('2026-03-05', '400.00', 'Cash', 'Groceries');
        $this->move('2026-03-06', '80.00', 'Cash', 'Travel');
        $this->move('2026-04-05', '1000.00', 'Cash', 'Eating out');

        $this->ask(ComparePeriods::class, [...self::APRIL, 'earlier_from' => '2026-03-01', 'earlier_to' => '2026-03-31'])->assertOk()->assertStructuredContent([
            ...self::APRIL, 'earlier_from' => '2026-03-01', 'earlier_to' => '2026-03-31',
            'spent' => ['amount' => '1000.00', 'earlier' => '480.00', 'difference' => '520.00'],
            'earned' => ['amount' => '0.00', 'earlier' => '0.00', 'difference' => '0.00'],
            'invested' => ['amount' => '0.00', 'earlier' => '0.00', 'difference' => '0.00'],
            'spending_by_category' => [
                ['name' => 'Food', 'amount' => '1000.00', 'earlier' => '400.00', 'difference' => '600.00'],
                ['name' => 'Travel', 'amount' => '0.00', 'earlier' => '80.00', 'difference' => '-80.00'],
            ],
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => null,
        ]);
    }

    public function test_recurring_totals_name_no_shop(): void
    {
        $account = BankAccount::factory()->for($this->user)->create();
        $shop = $this->pay($account, 'Secret Films', 'Entertainment', '500.00', ['2026-03-05', '2026-04-05']);
        $item = RecurringItem::create(['user_id' => $this->user->id, 'merchant_id' => $shop->id, 'kind' => RecurringKind::Subscription, 'frequency' => Frequency::Monthly, 'status' => RecurringStatus::Active]);
        $this->user->bankTransactions()->update(['recurring_item_id' => $item->id]);

        $this->ask(RecurringTotals::class)->assertOk()->assertDontSee('Secret Films')->assertStructuredContent([
            'monthly_total' => '500.00', 'count' => 1,
            'kinds' => [['kind' => 'subscription', 'count' => 1, 'monthly_total' => '500.00']],
            'currency' => 'INR', 'today' => '2026-05-10', 'newest_bank_payment' => '2026-04-05',
        ]);
    }

    public function test_it_shows_what_is_left_of_the_budgets(): void
    {
        $food = $this->user->ledgerAccounts()->where('name', 'Food')->sole();
        $this->actingAs($this->user)->putJson("/api/budgets/{$food->id}", ['month' => '2026-04', 'period' => 'month', 'amount' => '2000.00'])->assertSuccessful();
        $this->move('2026-04-05', '500.00', 'Cash', 'Groceries');

        $this->ask(BudgetTotals::class, ['month' => '2026-04'])->assertOk()->assertSee(['"category":"Food"', '"limit":"2000.00"', '"left":"1500.00"']);
    }

    public function test_it_only_ever_answers_about_the_one_who_asks(): void
    {
        $other = $this->registeredUser();
        $this->move('2026-04-02', '777.00', 'Cash', 'Groceries', $other);

        foreach ([PeriodTotals::class, CategoryTotals::class] as $tool) {
            $this->ask($tool, self::APRIL)->assertOk()->assertDontSee('777.00');
        }
        $this->ask(ComparePeriods::class, [...self::APRIL, 'earlier_from' => '2026-03-01', 'earlier_to' => '2026-03-31'])->assertOk()->assertDontSee('777.00');
    }

    public function test_nobody_and_a_suspended_user_get_nothing(): void
    {
        PennywhereServer::tool(PeriodTotals::class, self::APRIL)->assertHasErrors(['Nobody is signed in']);

        User::whereKey($this->user->id)->update(['status' => UserStatus::Suspended]);
        $this->ask(PeriodTotals::class, self::APRIL)->assertHasErrors(['Nobody is signed in']);
    }

    public function test_wrong_dates_are_explained(): void
    {
        $this->ask(PeriodTotals::class, ['from' => '2026-04-30', 'to' => '2026-04-01'])->assertHasErrors();
        $this->ask(PeriodTotals::class, ['from' => 'last month', 'to' => '2026-04-01'])->assertHasErrors();
        $this->ask(BudgetTotals::class, ['month' => 'April'])->assertHasErrors();
    }

    public function test_a_failure_keeps_its_details_from_the_ai(): void
    {
        config(['app.debug' => true]);
        $this->mock(LedgerTotals::class)->shouldReceive('total')->andThrow(new RuntimeException('UPI/secret narration'));

        $this->ask(PeriodTotals::class, self::APRIL)->assertHasErrors(['Pennywhere could not work this out.'])->assertDontSee('secret narration');
    }

    public function test_every_tool_only_reads(): void
    {
        $tools = (new ReflectionProperty(PennywhereServer::class, 'tools'))->getDefaultValue();

        $this->assertCount(5, $tools);
        foreach ($tools as $tool) {
            $this->assertTrue(app($tool)->annotations()['readOnlyHint'] ?? false, $tool);
        }
    }
}
