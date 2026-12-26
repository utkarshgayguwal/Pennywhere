<?php

namespace Tests\Feature\Dashboards;

use App\Enums\EntrySource;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class WidgetTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 12:00:00');
        $this->user = $this->registeredUser();
        $this->actingAs($this->user);
    }

    private function account(string $name, ?User $user = null): LedgerAccount
    {
        return ($user ?? $this->user)->ledgerAccounts()->where('name', $name)->sole();
    }

    private function move(string $date, string $amount, string $to, string $from, ?User $user = null): void
    {
        app(LedgerService::class)->move(
            $user ?? $this->user, $date, 'Sample', EntrySource::Import, $this->account($to, $user), $this->account($from, $user), BigDecimal::of($amount),
        );
    }

    private function widget(string $type, string $from = '2026-04-01', string $to = '2026-04-30'): TestResponse
    {
        return $this->getJson("/api/dashboard/widgets/{$type}?from={$from}&to={$to}");
    }

    public function test_spent_leaves_out_refunds_investments_transfers_and_other_people(): void
    {
        $this->move('2026-03-31', '100.10', 'Mess', 'Cash');
        $this->move('2026-04-01', '300.25', 'Mess', 'Cash');
        $this->move('2026-04-30', '200.00', 'Travel', 'Cash');
        $this->move('2026-05-01', '999.00', 'Travel', 'Cash');
        $this->move('2026-04-10', '50.00', 'Cash', 'Travel');
        $this->move('2026-04-10', '5000.00', 'Mutual funds', 'Cash');
        $this->move('2026-04-10', '700.00', 'Credit cards', 'Cash');
        $this->move('2026-04-10', '800.00', 'Mess', 'Cash', $this->registeredUser());

        $this->widget('spent')->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'OK',
            'data' => ['amount' => '450.25', 'previous' => ['amount' => '100.10', 'from' => '2026-03-01', 'to' => '2026-03-31'], 'change' => '350.15'],
            'errors' => null,
        ]);
        $this->widget('invested')->assertJsonPath('data.amount', '5000.00');
        $this->widget('earned')->assertJsonPath('data.amount', '0.00');
    }

    public function test_earned_adds_up_income(): void
    {
        $this->move('2026-04-01', '60000.00', 'Cash', 'Salary');
        $this->move('2026-03-01', '70000.00', 'Cash', 'Salary');

        $this->widget('earned')->assertJsonPath('data.amount', '60000.00')->assertJsonPath('data.change', '-10000.00');
    }

    public function test_the_total_equals_the_transactions_behind_it(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $spent = $this->widget('spent')->json('data.amount');

        $this->getJson('/api/transactions?kind=expense&from=2026-04-01&to=2026-04-30')->assertJsonPath('meta.money_out', $spent)->assertJsonPath('meta.money_in', '0.00');
    }

    public function test_wrong_requests(): void
    {
        $this->widget('weather')->assertNotFound();
        $this->widget('spent', '2026-04-30', '2026-04-01')->assertUnprocessable();
        $this->widget('spent', 'april')->assertUnprocessable();
    }

    public function test_months_show_at_least_six_and_fill_the_empty_ones(): void
    {
        $this->move('2025-10-31', '1.00', 'Mess', 'Cash');
        $this->move('2025-11-01', '10.00', 'Mess', 'Cash');
        $this->move('2026-04-30', '20.00', 'Travel', 'Cash');
        $this->move('2026-04-30', '30.00', 'Cash', 'Salary');

        $this->widget('months')
            ->assertJsonCount(6, 'data.months')
            ->assertJsonPath('data.months.0', ['month' => '2025-11', 'earned' => '0.00', 'spent' => '10.00'])
            ->assertJsonPath('data.months.1.spent', '0.00')
            ->assertJsonPath('data.months.5', ['month' => '2026-04', 'earned' => '30.00', 'spent' => '20.00']);
    }

    public function test_categories_are_grouped_under_their_parent_and_sorted(): void
    {
        $this->move('2026-04-01', '100.00', 'Travel', 'Cash');
        $this->move('2026-04-01', '60.00', 'Mess', 'Cash');
        $this->move('2026-04-01', '140.00', 'Groceries', 'Cash');
        $this->move('2026-04-01', '5.00', 'Shopping', 'Cash');
        $this->move('2026-04-02', '5.00', 'Cash', 'Shopping');

        $this->widget('categories')
            ->assertJsonPath('data.total', '300.00')
            ->assertJsonPath('data.categories.*.name', ['Food', 'Travel'])
            ->assertJsonPath('data.categories.*.share', ['66.7', '33.3'])
            ->assertJsonPath('data.categories.0.amount', '200.00')
            ->assertJsonPath('data.categories.0.parts.*.name', ['Groceries', 'Mess'])
            ->assertJsonPath('data.categories.0.parts.0.amount', '140.00');
    }

    public function test_a_category_with_more_refunds_than_spending_has_no_share(): void
    {
        $this->move('2026-04-01', '10.00', 'Mess', 'Cash');
        $this->move('2026-04-01', '4.00', 'Cash', 'Travel');

        $this->widget('categories')->assertJsonPath('data.total', '6.00')->assertJsonPath('data.categories.1.amount', '-4.00')->assertJsonPath('data.categories.1.share', null);
        $this->widget('categories', '2026-05-01', '2026-05-31')->assertJsonPath('data', ['total' => '0.00', 'categories' => []]);
    }

    public function test_needs_review_counts_what_has_no_category(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());
        $this->widget('needs_review')->assertJsonPath('data.count', 0);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $this->widget('needs_review')->assertJsonPath('data', ['count' => 2, 'money_in' => '50000.00', 'money_out' => '250.00']);
        $this->widget('needs_review', '2026-05-01', '2026-05-31')->assertJsonPath('data.count', 0);
    }
}
