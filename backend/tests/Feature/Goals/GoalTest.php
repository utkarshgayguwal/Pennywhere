<?php

namespace Tests\Feature\Goals;

use App\Enums\EntrySource;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class GoalTest extends TestCase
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

    private function pay(string $date, string $amount, string $to = 'Mutual funds', string $from = 'Salary'): void
    {
        app(LedgerService::class)->move($this->user, $date, 'Sample', EntrySource::Import, $this->account($to), $this->account($from), BigDecimal::of($amount));
    }

    /** @param array<string, mixed> $changes */
    private function body(array $changes = []): array
    {
        return ['name' => 'Laptop', 'target_amount' => '60000', 'target_date' => '2026-12-31', 'ledger_account_id' => $this->account('Mutual funds')->id, 'counts_all' => true, ...$changes];
    }

    /** @param array<string, mixed> $changes */
    private function add(array $changes = []): int
    {
        return $this->postJson('/api/goals', $this->body($changes))->assertCreated()->json('data.id');
    }

    /** @return array<string, mixed> */
    private function goal(int $id): array
    {
        return collect($this->getJson('/api/goals')->assertOk()->json('data.goals'))->firstWhere('id', $id);
    }

    /** @param array<string, mixed> $expected */
    private function assertGoal(int $id, array $expected): void
    {
        $goal = $this->goal($id);

        foreach ($expected as $key => $value) {
            $this->assertSame($value, $goal[$key], $key);
        }
    }

    public function test_a_goal_follows_its_account(): void
    {
        $this->pay('2026-01-05', '10000.00');
        $this->pay('2026-04-05', '8000.00');
        $this->pay('2026-05-05', '8000.00');
        $this->pay('2026-06-05', '8000.00');

        // 26,000 are left for 6 months. Lately 8,000 came in each month.
        $this->assertGoal($this->add(), [
            'saved' => '34000.00', 'left' => '26000.00', 'saved_percent' => 56, 'status' => 'on_track',
            'needed_per_month' => '4333.33', 'usual_per_month' => '8000.00', 'expected_month' => '2026-10',
        ]);
        $this->assertGoal($this->add(['ledger_account_id' => $this->account('Stocks')->id]), [
            'saved' => '0.00', 'status' => 'open', 'needed_per_month' => '10000.00', 'usual_per_month' => null, 'expected_month' => null,
        ]);
    }

    public function test_a_value_you_typed_counts(): void
    {
        $this->pay('2026-05-05', '10000.00');
        $this->putJson("/api/net-worth/accounts/{$this->account('Mutual funds')->id}", ['amount' => '61000', 'date' => '2026-06-20'])->assertOk();

        $this->assertGoal($this->add(), ['saved' => '61000.00', 'left' => '0.00', 'saved_percent' => 100, 'status' => 'reached', 'needed_per_month' => null, 'expected_month' => null]);
    }

    public function test_goals_can_share_an_account(): void
    {
        $this->pay('2026-01-05', '30000.00');
        $rest = $this->add();
        $trip = $this->add(['name' => 'Trip', 'target_amount' => '20000', 'counts_all' => false, 'saved' => '10000']);
        $this->assertGoal($trip, ['saved' => '10000.00', 'left' => '10000.00', 'saved_percent' => 50]);
        $this->assertGoal($rest, ['saved' => '20000.00']);

        $this->postJson("/api/goals/{$trip}/savings", ['amount' => '25000', 'date' => '2026-06-21'])->assertOk();
        $this->assertGoal($rest, ['saved' => '0.00']);
        $this->assertSame('-5000.00', collect($this->getJson('/api/goals')->json('data.accounts'))->firstWhere('name', $this->account('Mutual funds')->load('parent')->fullName())['free']);

        // The same money can't belong to two goals that both want all of it.
        $this->postJson('/api/goals', $this->body(['name' => 'Car']))->assertConflict();
        $this->patchJson("/api/goals/{$trip}", $this->body(['name' => 'Trip']))->assertConflict();
        $this->patchJson("/api/goals/{$rest}", $this->body(['name' => 'New laptop']))->assertOk();
        $this->assertGoal($rest, ['name' => 'New laptop']);

        // From everything to a part of it. The amount counts only once.
        foreach (['4000', '9000'] as $saved) {
            $this->patchJson("/api/goals/{$rest}", $this->body(['counts_all' => false, 'saved' => $saved]))->assertOk();
            $this->assertGoal($rest, ['saved' => '4000.00', 'counts_all' => false]);
        }
    }

    public function test_the_usual_saving_leaves_out_what_was_there_at_the_start(): void
    {
        $id = $this->add(['counts_all' => false, 'saved' => '20000']);
        $this->assertGoal($id, ['usual_per_month' => null, 'status' => 'open']);

        $this->travelTo('2026-08-21 12:00:00');
        $this->postJson("/api/goals/{$id}/savings", ['amount' => '3000', 'date' => '2026-07-21'])->assertOk();
        $this->postJson("/api/goals/{$id}/savings", ['amount' => '-1000', 'date' => '2026-08-01'])->assertOk();

        // 2,000 in 2 months. 38,000 are left for 4.
        $this->assertGoal($id, ['saved' => '22000.00', 'usual_per_month' => '1000.00', 'needed_per_month' => '9500.00', 'status' => 'behind', 'expected_month' => '2029-10']);
    }

    public function test_dates_that_passed_or_are_missing(): void
    {
        $this->pay('2026-01-05', '100.00');
        $this->assertGoal($this->add(['target_date' => '2026-06-20']), ['status' => 'late', 'needed_per_month' => null]);
        $this->assertGoal($this->add(['target_date' => null, 'counts_all' => false]), ['status' => 'open', 'needed_per_month' => null, 'target_date' => null]);
        // Everything is still needed in this month.
        $this->assertGoal($this->add(['target_date' => '2026-06-21', 'counts_all' => false]), ['needed_per_month' => '60000.00']);
    }

    public function test_an_amount_can_be_removed_but_a_goal_never_goes_below_zero(): void
    {
        $id = $this->add(['counts_all' => false, 'saved' => '500']);
        $this->postJson("/api/goals/{$id}/savings", ['amount' => '-500.01', 'date' => '2026-06-21'])->assertConflict();
        $this->postJson("/api/goals/{$id}/savings", ['amount' => '-200', 'date' => '2026-06-21'])->assertOk();
        [$taken, $first] = $this->goal($id)['savings'];
        $this->assertSame('-200.00', $taken['amount']);

        $this->deleteJson("/api/goals/savings/{$first['id']}")->assertConflict();
        $this->deleteJson("/api/goals/savings/{$taken['id']}")->assertNoContent();
        $this->assertGoal($id, ['saved' => '500.00']);

        $all = $this->add();
        $this->postJson("/api/goals/{$all}/savings", ['amount' => '1', 'date' => '2026-06-21'])->assertConflict();
        $this->deleteJson("/api/goals/{$id}")->assertNoContent();
        $this->getJson('/api/goals')->assertJsonCount(1, 'data.goals');
    }

    public function test_the_dashboard_shows_the_goals_that_end_soonest(): void
    {
        $part = ['counts_all' => false];
        $this->add([...$part, 'name' => 'Done', 'target_amount' => '10', 'target_date' => '2026-07-01', 'saved' => '10']);
        $this->add([...$part, 'name' => 'Some day', 'target_date' => null]);
        foreach (['E' => '05', 'D' => '04', 'C' => '03', 'B' => '02'] as $name => $month) {
            $this->add([...$part, 'name' => $name, 'target_date' => "2027-{$month}-01"]);
        }

        // An old period changes nothing: a goal is always as of today.
        $url = '/api/dashboard/widgets/goals?from=2025-01-01&to=2025-01-31';
        $this->getJson($url)->assertOk()->assertJsonPath('data.count', 6)->assertJsonPath('data.items.*.name', ['B', 'C', 'D', 'E', 'Some day']);
        $this->actingAs($this->registeredUser())->getJson($url)->assertJsonPath('data', ['count' => 0, 'items' => []]);
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach ([['target_amount' => '0'], ['target_amount' => '1.001'], ['name' => ''], ['ledger_account_id' => $this->account('Groceries')->id], ['ledger_account_id' => $this->account('Bank accounts')->id], ['ledger_account_id' => $this->account('Loans')->id]] as $wrong) {
            $this->postJson('/api/goals', $this->body($wrong))->assertUnprocessable();
        }

        $id = $this->add(['counts_all' => false]);
        $this->postJson("/api/goals/{$id}/savings", ['amount' => '0', 'date' => '2026-06-21'])->assertUnprocessable();
        $this->postJson("/api/goals/{$id}/savings", ['amount' => '5', 'date' => '2026-06-22'])->assertUnprocessable();
    }

    public function test_an_account_with_a_goal_stays(): void
    {
        $bank = $this->sbiAccount($this->user);
        $this->add(['ledger_account_id' => $bank->ledger_account_id]);
        $this->deleteJson("/api/bank-accounts/{$bank->id}")->assertConflict();

        $gold = $this->postJson('/api/categories', ['name' => 'Gold coins', 'kind' => 'investment'])->assertCreated()->json('data.id');
        $id = $this->add(['ledger_account_id' => $gold]);
        $funds = $this->add();
        $this->deleteJson("/api/categories/{$gold}")->assertConflict();
        $merge = ['into_id' => $this->account('Mutual funds')->id];
        $this->postJson("/api/categories/{$gold}/merge", $merge)->assertConflict();

        $this->deleteJson("/api/goals/{$funds}")->assertNoContent();
        $this->postJson("/api/categories/{$gold}/merge", $merge)->assertOk();
        $this->assertGoal($id, ['account_id' => $merge['into_id']]);
    }

    public function test_nobody_else_can_reach_a_goal(): void
    {
        $id = $this->add(['counts_all' => false, 'saved' => '500']);
        $saving = $this->goal($id)['savings'][0]['id'];
        $theirs = $this->body();

        $this->actingAs($this->registeredUser());
        $this->getJson('/api/goals')->assertJsonCount(0, 'data.goals');
        $this->patchJson("/api/goals/{$id}", $theirs)->assertNotFound();
        $this->deleteJson("/api/goals/{$id}")->assertNotFound();
        $this->postJson("/api/goals/{$id}/savings", ['amount' => '1', 'date' => '2026-06-21'])->assertNotFound();
        $this->deleteJson("/api/goals/savings/{$saving}")->assertNotFound();
        $this->postJson('/api/goals', $theirs)->assertUnprocessable();
    }
}
