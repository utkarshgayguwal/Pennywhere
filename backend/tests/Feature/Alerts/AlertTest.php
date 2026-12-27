<?php

namespace Tests\Feature\Alerts;

use App\Enums\EntrySource;
use App\Enums\RecurringStatus;
use App\Models\BankAccount;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use App\Services\Recurring\RecurringService;
use Brick\Math\BigDecimal;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use ImportsStatements, MakesPayments;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 12:00:00');
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
        $this->actingAs($this->user);
    }

    private function idOf(string $account): int
    {
        return $this->user->ledgerAccounts()->where('name', $account)->sole()->id;
    }

    /** @return list<array<string, mixed>> */
    private function alerts(string $type): array
    {
        return collect($this->getJson('/api/alerts')->assertOk()->json('data.alerts'))->where('type', $type)->values()->all();
    }

    private function rule(string $type, bool $isActive, ?string $limit = null): void
    {
        $this->putJson("/api/alerts/rules/{$type}", ['is_active' => $isActive, ...($limit === null ? [] : ['limit' => $limit])])->assertOk();
    }

    private function repeats(): void
    {
        app(RecurringService::class)->refresh($this->user);
        RecurringItem::query()->update(['status' => RecurringStatus::Active]);
    }

    public function test_a_new_user_has_no_alerts_and_every_rule_is_on(): void
    {
        $data = $this->getJson('/api/alerts')->assertOk()->json('data');
        $this->assertSame([], $data['alerts']);
        $this->assertSame(['low_balance', 'payment_due', 'budget', 'large_payment', 'price_rise', 'missed_payment', 'goal_behind', 'old_statement'], array_column($data['rules'], 'type'));
        $this->assertSame([true], array_unique(array_column($data['rules'], 'is_active')));
        $this->assertSame('80.00', $data['rules'][2]['limit']);
    }

    public function test_a_budget_is_told_when_nearly_used_and_again_when_over(): void
    {
        $this->putJson("/api/budgets/{$this->idOf('Food')}", ['month' => '2026-05', 'amount' => '1000', 'period' => 'month'])->assertOk();
        $this->pay($this->account, 'Cafe', 'Eating out', '790.00', ['2026-06-02']);
        $this->assertSame([], $this->alerts('budget'));

        $this->pay($this->account, 'Cafe', 'Eating out', '60.00', ['2026-06-03']);
        [$near] = $this->alerts('budget');
        $this->assertSame(['name' => 'Food', 'month' => '2026-06', 'period' => 'month', 'used_percent' => 85, 'limit' => '1000.00', 'over' => null], $near['facts']);

        $this->postJson('/api/alerts/read', ['keys' => [$near['key']]])->assertOk();
        $this->assertTrue($this->alerts('budget')[0]['is_read']);
        $this->pay($this->account, 'Cafe', 'Eating out', '200.00', ['2026-06-04']);
        [$over] = $this->alerts('budget');
        $this->assertSame([false, '50.00'], [$over['is_read'], $over['facts']['over']]);

        // The statement of June comes in July.
        $this->travelTo('2026-07-03 12:00:00');
        $this->assertSame($over['key'], $this->alerts('budget')[0]['key']);
        $this->travelTo('2026-09-03 12:00:00');
        $this->assertSame([], $this->alerts('budget'));
    }

    public function test_recurring_payments_that_are_due_dearer_or_missing(): void
    {
        $this->pay($this->account, 'Films', 'Subscriptions', '200.00', ['2026-04-17', '2026-05-17']);
        $this->pay($this->account, 'Funds', 'Mutual funds', '5000.00', ['2026-04-05', '2026-05-05']);
        $this->pay($this->account, 'Songs', 'Subscriptions', '100.00', ['2026-04-12', '2026-05-12']);
        $this->pay($this->account, 'Songs', 'Subscriptions', '120.00', ['2026-06-12']);
        $this->repeats();
        app(RecurringService::class)->refresh($this->user);

        $this->assertSame([['name' => 'Films', 'date' => '2026-06-17', 'amount' => '200.00']], array_column($this->alerts('payment_due'), 'facts'));
        $this->assertSame([['name' => 'Songs', 'date' => '2026-06-12', 'amount' => '120.00', 'rise' => '20.00']], array_column($this->alerts('price_rise'), 'facts'));
        // The statement reaches 12 June, and the fund was due on the 5th.
        $this->assertSame([['name' => 'Funds', 'date' => '2026-06-05']], array_column($this->alerts('missed_payment'), 'facts'));

        $this->rule('payment_due', true, '1');
        $this->assertSame([], $this->alerts('payment_due'));
        $this->rule('missed_payment', false);
        $this->assertSame([], $this->alerts('missed_payment'));
    }

    public function test_a_large_payment_that_is_no_transfer_and_not_expected(): void
    {
        $this->pay($this->account, 'Phones', 'Shopping', '15000.00', ['2026-06-10']);
        $this->pay($this->account, 'Phones', 'Shopping', '15000.00', ['2026-03-10']);
        $this->pay($this->account, 'Cafe', 'Eating out', '9999.99', ['2026-06-11']);
        $second = $this->sbiAccount($this->user);
        $second->ledgerAccount->update(['name' => 'Second account']);
        $this->pay($this->account, 'Me', 'Second account', '50000.00', ['2026-06-12']);

        $this->assertSame([['name' => 'Phones', 'date' => '2026-06-10', 'amount' => '15000.00']], array_column($this->alerts('large_payment'), 'facts'));
        $this->rule('large_payment', true, '9999.99');
        $this->assertCount(2, $this->alerts('large_payment'));
    }

    public function test_a_low_balance_in_the_coming_months(): void
    {
        $earn = fn (string $date) => app(LedgerService::class)->move(
            $this->user, $date, 'Salary', EntrySource::Import, $this->account->ledgerAccount,
            $this->user->ledgerAccounts()->where('name', 'Salary')->sole(), BigDecimal::of('5000.00'),
        );
        $earn('2026-05-01');
        $earn('2026-05-02');
        $this->pay($this->account, 'Shop', 'Groceries', '4000.00', ['2026-05-28']);

        // 6,000 now and 6,000 more each month.
        $this->assertSame([], $this->alerts('low_balance'));
        $this->rule('low_balance', true, '12000.01');
        $this->assertSame([['month' => '2026-06', 'amount' => '12000.00']], array_column($this->alerts('low_balance'), 'facts'));
    }

    public function test_an_old_statement_and_a_goal_that_is_late(): void
    {
        $this->pay($this->account, 'Shop', 'Groceries', '10.00', ['2026-05-06']);
        $this->assertSame([], $this->alerts('old_statement'));
        $this->travelTo('2026-06-16 12:00:00');
        $this->assertSame([['name' => $this->account->nickname, 'date' => '2026-05-06']], array_column($this->alerts('old_statement'), 'facts'));

        $this->postJson('/api/goals', ['name' => 'Trip', 'target_amount' => '500', 'target_date' => '2026-06-01', 'ledger_account_id' => $this->idOf('Cash'), 'counts_all' => false])->assertCreated();
        $this->assertSame([['name' => 'Trip', 'date' => '2026-06-01', 'left' => '500.00', 'needed_per_month' => null]], array_column($this->alerts('goal_behind'), 'facts'));
    }

    public function test_reading_and_rules_belong_to_one_user(): void
    {
        $this->pay($this->account, 'Phones', 'Shopping', '15000.00', ['2026-06-10', '2026-06-11']);
        [$new, $old] = $this->alerts('large_payment');

        $other = $this->registeredUser();
        $this->actingAs($other)->postJson('/api/alerts/read', ['keys' => [$new['key']]])->assertOk();
        $this->rule('large_payment', false, '1');
        $this->assertSame([], $this->getJson('/api/alerts')->json('data.alerts'));

        // Reading twice is fine, and unread ones come first.
        $this->actingAs($this->user);
        $this->assertFalse($this->alerts('large_payment')[0]['is_read']);
        $this->postJson('/api/alerts/read', ['keys' => [$new['key']]])->assertOk();
        $this->postJson('/api/alerts/read', ['keys' => [$new['key']]])->assertOk();
        $this->assertSame([$old['key'], $new['key']], array_column($this->alerts('large_payment'), 'key'));
    }

    public function test_the_dashboard_shows_five_unread_alerts(): void
    {
        $this->pay($this->account, 'Phones', 'Shopping', '15000.00', array_map(fn (int $day) => "2026-06-0{$day}", range(1, 7)));
        $this->postJson('/api/alerts/read', ['keys' => [$this->alerts('large_payment')[0]['key']]])->assertOk();

        $data = $this->getJson('/api/dashboard/widgets/alerts?from=2025-01-01&to=2025-01-31')->assertOk()->json('data');
        $this->assertSame([6, 5, '2026-06-06'], [$data['count'], count($data['items']), $data['items'][0]['facts']['date']]);
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach ([['budget', '0'], ['budget', '101'], ['budget', null], ['payment_due', '32'], ['old_statement', '6'], ['large_payment', '0'], ['low_balance', '-1'], ['price_rise', '5']] as [$type, $limit]) {
            $this->putJson("/api/alerts/rules/{$type}", ['is_active' => true, 'limit' => $limit])->assertUnprocessable()->assertJsonValidationErrors('limit');
        }

        $this->putJson('/api/alerts/rules/budget', ['is_active' => true, 'limit' => '101'])->assertJsonPath('errors.limit.0', 'Enter a number from 1 to 100.');
        $this->putJson('/api/alerts/rules/weather', ['is_active' => true])->assertNotFound();
        $this->postJson('/api/alerts/read', ['keys' => []])->assertUnprocessable();
        $this->postJson('/api/alerts/read', ['keys' => ['<b>']])->assertUnprocessable();
    }
}
