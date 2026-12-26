<?php

namespace Tests\Feature\Budgets;

use App\Enums\EntrySource;
use App\Models\Budget;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-21 12:00:00');
        $this->user = $this->registeredUser();
        $this->actingAs($this->user);
    }

    private function category(string $name, ?User $user = null): LedgerAccount
    {
        return ($user ?? $this->user)->ledgerAccounts()->where('name', $name)->sole();
    }

    private function spend(string $date, string $amount, string $category, bool $isRefund = false): void
    {
        [$to, $from] = $isRefund ? ['Cash', $category] : [$category, 'Cash'];
        app(LedgerService::class)->move($this->user, $date, 'Sample', EntrySource::Import, $this->category($to), $this->category($from), BigDecimal::of($amount));
    }

    /** @param array<string, mixed> $changes */
    private function set(string $category, string $amount, array $changes = []): TestResponse
    {
        return $this->putJson("/api/budgets/{$this->category($category)->id}", ['amount' => $amount, 'period' => 'month', 'month' => '2026-06', ...$changes]);
    }

    private function show(string $month = '2026-06'): TestResponse
    {
        return $this->getJson("/api/budgets?month={$month}")->assertOk();
    }

    /** @return array<string, string> category => limit */
    private function limits(string $month): array
    {
        return array_column(array_map(fn (array $item) => ['name' => $item['category']['name'], 'limit' => $item['limit']], $this->show($month)->json('data.items')), 'limit', 'name');
    }

    public function test_it_compares_a_limit_with_the_spending_of_the_month(): void
    {
        $this->spend('2026-05-31', '999.00', 'Food');
        $this->spend('2026-06-01', '1000.00', 'Food');
        $this->spend('2026-06-02', '700.50', 'Groceries');
        $this->spend('2026-06-03', '200.50', 'Groceries', isRefund: true);
        $this->spend('2026-06-04', '300.00', 'Travel');

        $this->set('Food', '5000')->assertOk()->assertJson(['data' => [
            'month' => '2026-06',
            'items' => [[
                'category' => ['name' => 'Food'], 'period' => 'month', 'from' => '2026-06-01', 'to' => '2026-06-30',
                'limit' => '5000.00', 'spent' => '1500.00', 'left' => '3500.00', 'used_percent' => 30,
            ]],
            'total' => ['limit' => '5000.00', 'spent' => '1500.00', 'left' => '3500.00'],
            // Ten days are left, the 21st included.
            'per_day' => '350.00',
            'without_budget' => '300.00',
        ]]);
    }

    public function test_a_sub_category_is_not_counted_twice_in_the_total(): void
    {
        $this->spend('2026-06-02', '800.00', 'Groceries');
        $this->spend('2026-06-02', '50.00', 'Mess');
        $this->set('Food', '1000');
        $this->set('Groceries', '600');
        $data = $this->set('Travel', '500')->json('data');

        $this->assertSame(['Food > Groceries', 'Food', 'Travel'], array_map(fn (array $item) => $item['category']['name'], $data['items']));
        $this->assertSame(['-200.00', 133], [$data['items'][0]['left'], $data['items'][0]['used_percent']]);
        $this->assertSame(['1500.00', '850.00'], [$data['total']['limit'], $data['total']['spent']]);
        $this->assertSame('0.00', $data['without_budget']);
    }

    public function test_a_yearly_limit_counts_from_january_and_stays_out_of_the_monthly_total(): void
    {
        $this->spend('2025-12-31', '9000.00', 'Travel');
        $this->spend('2026-01-01', '4000.00', 'Travel');
        $this->spend('2026-06-01', '1000.00', 'Travel');

        $this->set('Travel', '20000', ['period' => 'year'])->assertJson(['data' => [
            'items' => [['period' => 'year', 'from' => '2026-01-01', 'to' => '2026-06-30', 'spent' => '5000.00', 'left' => '15000.00']],
            'total' => null, 'per_day' => null, 'without_budget' => '0.00',
        ]]);
    }

    public function test_a_change_counts_from_its_month_on_and_earlier_months_keep_their_limit(): void
    {
        $this->set('Food', '3000', ['month' => '2026-03']);
        $this->set('Food', '5000', ['month' => '2026-05']);
        $this->assertSame([[], ['Food' => '3000.00'], ['Food' => '3000.00'], ['Food' => '5000.00'], ['Food' => '5000.00']], array_map($this->limits(...), ['2026-02', '2026-03', '2026-04', '2026-05', '2026-06']));

        // Once more for the same month, then a change that starts earlier.
        $this->set('Food', '4500', ['month' => '2026-05']);
        $this->assertSame(['Food' => '4500.00'], $this->limits('2026-06'));
        $this->set('Food', '2000', ['month' => '2026-04']);
        $this->assertSame([['Food' => '3000.00'], ['Food' => '2000.00']], [$this->limits('2026-03'), $this->limits('2026-06')]);

        $url = "/api/budgets/{$this->category('Food')->id}";
        $this->deleteJson($url, ['month' => '2026-05'])->assertOk()->assertJsonPath('data.items', []);
        $this->assertSame([['Food' => '2000.00'], []], [$this->limits('2026-04'), $this->limits('2026-06')]);
        $this->deleteJson($url, ['month' => '2026-01'])->assertOk();
        $this->assertSame(0, Budget::count());
    }

    public function test_the_usual_spending_is_an_average_of_the_months_before(): void
    {
        $this->spend('2026-04-10', '100.00', 'Groceries');
        $this->spend('2026-05-10', '200.01', 'Mess');
        $this->spend('2026-06-10', '900.00', 'Groceries');

        // Only two months, because nothing is known about March.
        $usual = $this->show()->json('data.usual');
        $this->assertSame(['150.01', '50.00'], [$usual[$this->category('Food')->id], $usual[$this->category('Groceries')->id]]);
        $this->assertSame('{}', json_encode($this->show('2026-04')->original['data']['usual']));
    }

    public function test_the_dashboard_shows_the_five_closest_to_their_limit(): void
    {
        foreach (['Food', 'Home', 'Transport', 'Health', 'Travel', 'Education'] as $index => $category) {
            $this->set($category, '1000', ['month' => '2026-05']);
            $this->spend('2026-06-02', (string) (100 * ($index + 1)), $category);
        }

        // A year that is still running shows this month.
        $data = $this->getJson('/api/dashboard/widgets/budgets?from=2026-01-01&to=2026-12-31')->assertOk()->json('data');
        $this->assertSame(['2026-06', 6, '6000.00'], [$data['month'], $data['count'], $data['total']['limit']]);
        $this->assertSame([60, 50, 40, 30, 20], array_column($data['items'], 'used_percent'));

        $this->getJson('/api/dashboard/widgets/budgets?from=2026-04-01&to=2026-04-30')->assertJsonPath('data.count', 0);
        $this->getJson('/api/dashboard/widgets/budgets?from=2026-08-01&to=2026-08-31')->assertOk()->assertJsonPath('data.month', '2026-08');
    }

    public function test_wrong_input_and_other_peoples_categories_are_refused(): void
    {
        foreach ([['amount' => '0'], ['amount' => '1.234'], ['period' => 'week'], ['month' => '2026-07'], ['month' => '2026-13'], ['month' => null]] as $wrong) {
            $this->set('Food', '100', $wrong)->assertUnprocessable()->assertJsonValidationErrorFor(key($wrong));
        }

        $this->category('Travel')->update(['archived_at' => now()]);
        foreach (['Salary', 'Mutual funds', 'Uncategorized', 'Travel'] as $category) {
            $this->set($category, '100')->assertUnprocessable()->assertJsonValidationErrorFor('category_id');
        }

        $theirs = $this->category('Food', $this->registeredUser())->id;
        $this->putJson("/api/budgets/{$theirs}", ['amount' => '100', 'period' => 'month', 'month' => '2026-06'])->assertNotFound();
        $this->deleteJson("/api/budgets/{$theirs}", ['month' => '2026-06'])->assertNotFound();
        $this->assertSame(0, Budget::count());
    }

    public function test_a_merged_category_brings_its_limit_unless_the_other_has_one(): void
    {
        $this->set('Travel', '100');
        $this->set('Health', '300');
        $merge = fn (string $from, string $into) => $this->postJson("/api/categories/{$this->category($from)->id}/merge", ['into_id' => $this->category($into)->id])->assertOk();

        $merge('Travel', 'Entertainment');
        $this->assertSame(['Entertainment' => '100.00', 'Health' => '300.00'], collect($this->limits('2026-06'))->sortKeys()->all());
        $merge('Entertainment', 'Health');
        $this->assertSame(['Health' => '300.00'], $this->limits('2026-06'));
    }
}
