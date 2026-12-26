<?php

namespace Tests\Feature\Reports;

use App\Enums\EntrySource;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Tests\TestCase;

class ReportTest extends TestCase
{
    private const string APRIL = 'from=2026-04-01&to=2026-04-30';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->actingAs($this->user);
    }

    private function account(string $name): LedgerAccount
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole();
    }

    private function move(string $date, string $amount, string $from, string $to, EntrySource $source = EntrySource::Import): void
    {
        app(LedgerService::class)->move($this->user, $date, 'Sample', $source, $this->account($to), $this->account($from), BigDecimal::of($amount));
    }

    /** @return array<string, string> what => amount */
    private function side(string $side): array
    {
        $flows = $this->getJson('/api/reports/money-flow?'.self::APRIL)->assertOk()->json("data.{$side}");

        return array_combine(array_map(fn (array $flow) => $flow['kind'].($flow['name'] ? ": {$flow['name']}" : ''), $flows), array_column($flows, 'amount'));
    }

    public function test_money_in_equals_money_out_and_what_is_kept(): void
    {
        $this->move('2026-04-01', '9999.00', 'Opening balances', 'Cash', EntrySource::OpeningBalance);
        $this->move('2026-04-01', '50000.00', 'Salary', 'Cash');
        $this->move('2026-04-02', '1500.50', 'Cash', 'Groceries');
        $this->move('2026-04-03', '500.00', 'Cash', 'Eating out');
        $this->move('2026-04-04', '10000.00', 'Cash', 'Stocks');
        $this->move('2026-04-05', '3000.00', 'Cash', 'Loans');
        $this->move('2026-04-06', '700.00', 'Cash', 'Wallets');
        $this->move('2026-05-01', '100.00', 'Cash', 'Travel');

        // Money in a wallet is still there, and sub-categories are part of Food.
        $this->assertSame(['income: Salary' => '50000.00'], $this->side('in'));
        $this->assertSame(['kept' => '34999.50', 'invested: Stocks' => '10000.00', 'paid_back: Loans' => '3000.00', 'spending: Food' => '2000.50'], $this->side('out'));
        $this->getJson('/api/reports/money-flow?'.self::APRIL)->assertJsonPath('data.total', '50000.00');
    }

    public function test_money_can_go_the_unusual_way(): void
    {
        $this->move('2026-04-01', '300.00', 'Travel', 'Cash');
        $this->move('2026-04-02', '2000.00', 'Stocks', 'Cash');
        $this->move('2026-04-03', '100.00', 'Loans', 'Cash');
        $this->move('2026-04-04', '50.00', 'Cash', 'Salary');
        $this->move('2026-04-05', '5000.00', 'Cash', 'Rent');

        $this->assertSame(['savings' => '2650.00', 'withdrawn: Stocks' => '2000.00', 'refund: Travel' => '300.00', 'borrowed: Loans' => '100.00'], $this->side('in'));
        $this->assertSame(['spending: Home' => '5000.00', 'returned: Salary' => '50.00'], $this->side('out'));
    }

    public function test_a_period_without_money_has_no_flow(): void
    {
        $this->getJson('/api/reports/money-flow?'.self::APRIL)->assertOk()->assertExactJson(['success' => true, 'message' => 'OK', 'data' => ['total' => '0.00', 'in' => [], 'out' => []], 'errors' => null]);
    }

    public function test_it_lists_each_category_month_by_month(): void
    {
        $this->move('2026-03-31', '1.00', 'Cash', 'Travel');
        $this->move('2026-04-10', '100.00', 'Cash', 'Groceries');
        $this->move('2026-04-11', '50.00', 'Cash', 'Food');
        $this->move('2026-06-10', '25.00', 'Cash', 'Eating out');
        $this->move('2026-06-11', '900.00', 'Cash', 'Travel');
        $this->move('2026-06-12', '100.00', 'Travel', 'Cash');

        $this->getJson('/api/reports/categories?from=2026-04-01&to=2026-06-30&kind=expense')->assertOk()->assertJson(['data' => [
            'months' => ['2026-04', '2026-05', '2026-06'],
            'categories' => [
                ['name' => 'Travel', 'amounts' => ['0.00', '0.00', '800.00'], 'total' => '800.00', 'average' => '266.67'],
                ['name' => 'Food', 'amounts' => ['150.00', '0.00', '25.00'], 'total' => '175.00', 'average' => '58.33'],
            ],
            'amounts' => ['150.00', '0.00', '825.00'], 'total' => '975.00', 'average' => '325.00',
        ]]);

        $file = $this->get('/api/reports/categories/export?from=2026-05-01&to=2026-06-30&kind=expense')->assertOk()->assertDownload('expense-by-month-2026-05-01-to-2026-06-30.csv');
        $this->assertSame(
            "\u{FEFF}Category,2026-05,2026-06,Total,\"Average per month\"\nTravel,0.00,800.00,800.00,400.00\nFood,0.00,25.00,25.00,12.50\nAll,0.00,825.00,825.00,412.50\n",
            $file->streamedContent(),
        );
    }

    public function test_wrong_periods_and_other_users(): void
    {
        $this->move('2026-04-10', '100.00', 'Cash', 'Groceries');
        $this->getJson('/api/reports/categories?from=2024-01-01&to=2026-06-30&kind=expense')->assertJsonValidationErrors('to');
        $this->getJson('/api/reports/categories?'.self::APRIL)->assertJsonValidationErrors('kind');
        $this->getJson('/api/reports/money-flow')->assertJsonValidationErrors(['from', 'to']);

        $this->actingAs($this->registeredUser());
        $this->getJson('/api/reports/money-flow?'.self::APRIL)->assertJsonPath('data.total', '0.00');
        $this->getJson('/api/reports/categories?'.self::APRIL.'&kind=expense')->assertJsonPath('data.categories', []);
    }
}
