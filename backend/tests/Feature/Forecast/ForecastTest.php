<?php

namespace Tests\Feature\Forecast;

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

class ForecastTest extends TestCase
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

    private function earn(string $date, string $amount): void
    {
        app(LedgerService::class)->move(
            $this->user, $date, 'Salary', EntrySource::Import, $this->account->ledgerAccount,
            $this->user->ledgerAccounts()->where('name', 'Salary')->sole(), BigDecimal::of($amount),
        );
    }

    /** Each month from March to May: 20,000 in, 5,000 for a fund on the 5th, and 6,000, 7,000 and 8,000 for other things. */
    private function threeMonths(): void
    {
        foreach (['2026-03' => '6000.00', '2026-04' => '7000.00', '2026-05' => '8000.00'] as $month => $spent) {
            $this->earn("{$month}-01", '20000.00');
            $this->pay($this->account, "Shop {$month}", 'Groceries', $spent, ["{$month}-28"]);
        }

        $this->pay($this->account, 'Funds', 'Mutual funds', '5000.00', ['2026-03-05', '2026-04-05', '2026-05-05']);
        app(RecurringService::class)->refresh($this->user);
        RecurringItem::query()->update(['status' => RecurringStatus::Active]);
    }

    /** @return array<string, mixed> */
    private function forecast(int $months = 3): array
    {
        return $this->getJson("/api/forecast?months={$months}")->assertOk()->json('data');
    }

    /** @param array<string, mixed> $changes */
    private function plan(array $changes = []): int
    {
        return $this->postJson('/api/forecast/planned', ['name' => 'Bonus', 'direction' => 'in', 'amount' => '9000', 'month' => '2026-07', 'is_monthly' => false, ...$changes])->assertCreated()->json('data.id');
    }

    public function test_the_coming_months_follow_the_usual_ones(): void
    {
        $this->threeMonths();
        $data = $this->forecast();

        // 60,000 came in, and 15,000 and 21,000 went out.
        $this->assertSame([null, '2026-05-28', '24000.00', null], [$data['problem'], $data['known_until'], $data['now'], $data['runs_out']]);
        $this->assertSame(['months' => ['2026-03', '2026-04', '2026-05'], 'in' => '20000.00', 'other' => '7000.00'], $data['usual']);
        $this->assertSame([['month' => '2026-03', 'end' => '9000.00'], ['month' => '2026-04', 'end' => '17000.00'], ['month' => '2026-05', 'end' => '24000.00']], $data['past']);
        $this->assertSame(['month' => '2026-06', 'is_rest' => false, 'in' => '20000.00', 'recurring' => '5000.00', 'other' => '7000.00', 'end' => '32000.00', 'planned' => []], $data['months'][0]);
        $this->assertSame(['32000.00', '40000.00', '48000.00', '56000.00'], array_column($data['months'], 'end'));
        $this->assertCount(13, $this->forecast(12)['months']);
    }

    public function test_a_month_that_is_known_in_part_only_adds_the_rest(): void
    {
        $this->threeMonths();
        $this->earn('2026-06-01', '20000.00');
        $this->pay($this->account, 'Funds', 'Mutual funds', '5000.00', ['2026-06-05']);
        $this->pay($this->account, 'Cafe', 'Eating out', '3000.00', ['2026-06-10']);
        app(RecurringService::class)->refresh($this->user);

        // 36,000 now, and 4,000 of the usual 7,000 are still to be spent. The end is the same as before.
        $data = $this->forecast();
        $this->assertSame('36000.00', $data['now']);
        $this->assertSame(['month' => '2026-06', 'is_rest' => true, 'in' => '0.00', 'recurring' => '0.00', 'other' => '4000.00', 'end' => '32000.00', 'planned' => []], $data['months'][0]);
        $this->assertSame(['2026-03', '2026-04', '2026-05'], array_column($data['past'], 'month'));
        $this->assertSame('24000.00', $data['past'][2]['end']);
        $this->assertSame('40000.00', $data['months'][1]['end']);
    }

    public function test_months_missing_from_the_statements_are_estimated_too(): void
    {
        $this->threeMonths();

        $this->travelTo('2026-07-03 12:00:00');
        $data = $this->forecast();
        $this->assertSame(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10'], array_column($data['months'], 'month'));
        $this->assertSame('32000.00', $data['months'][0]['end']);

        $this->travelTo('2026-08-31 12:00:00');
        $this->assertNull($this->forecast()['problem']);
        $this->travelTo('2026-09-01 12:00:00');
        $this->assertSame(['old_records', []], [$this->forecast()['problem'], $this->forecast()['months']]);
    }

    public function test_moving_money_between_own_accounts_changes_nothing(): void
    {
        $this->threeMonths();
        $second = $this->sbiAccount($this->user);
        app(LedgerService::class)->move($this->user, '2026-05-10', 'Own transfer', EntrySource::Import, $second->ledgerAccount, $this->account->ledgerAccount, BigDecimal::of('4000.00'));

        $this->assertSame('24000.00', $this->forecast()['now']);
        $this->assertSame('7000.00', $this->forecast()['usual']['other']);
    }

    public function test_planned_amounts_count_in_their_month(): void
    {
        $this->threeMonths();
        $this->plan();
        $laptop = $this->plan(['name' => 'Laptop', 'direction' => 'out', 'amount' => '50000', 'month' => '2026-08']);

        $data = $this->forecast();
        $this->assertSame(['32000.00', '49000.00', '7000.00', '15000.00'], array_column($data['months'], 'end'));
        $this->assertSame([['name' => 'Laptop', 'direction' => 'out', 'amount' => '50000.00']], $data['months'][2]['planned']);

        $this->patchJson("/api/forecast/planned/{$laptop}", ['name' => 'Laptop', 'direction' => 'out', 'amount' => '60000', 'month' => '2026-08', 'is_monthly' => false])->assertOk();
        $this->assertSame(['-3000.00', '2026-08'], [$this->forecast()['months'][2]['end'], $this->forecast()['runs_out']]);

        $this->deleteJson("/api/forecast/planned/{$laptop}")->assertNoContent();
        $this->assertSame('57000.00', $this->forecast()['months'][2]['end']);
    }

    public function test_a_monthly_plan_is_not_counted_twice_once_it_is_usual(): void
    {
        $this->threeMonths();
        $this->plan(['name' => 'Raise', 'amount' => '3000', 'month' => '2026-05', 'is_monthly' => true]);

        // May is one of the three usual months, so a third of the raise is in the average already.
        $this->assertSame('22000.00', $this->forecast()['months'][0]['in']);

        $this->plan(['name' => 'Old', 'month' => '2026-05']);
        $this->assertSame([false, true], array_column($this->forecast()['planned'], 'is_over'));
        $this->assertSame('22000.00', $this->forecast()['months'][0]['in']);
    }

    public function test_the_dashboard_shows_the_next_three_months(): void
    {
        $this->threeMonths();
        $this->travelTo('2026-07-03 12:00:00');

        // June is missing from the statements. It is counted, but not shown.
        $this->getJson('/api/dashboard/widgets/forecast?from=2025-01-01&to=2025-01-31')->assertOk()->assertJsonPath('data', [
            'problem' => null, 'now' => '24000.00', 'runs_out' => null, 'months' => [
                ['month' => '2026-07', 'end' => '40000.00'], ['month' => '2026-08', 'end' => '48000.00'],
                ['month' => '2026-09', 'end' => '56000.00'], ['month' => '2026-10', 'end' => '64000.00'],
            ],
        ]);
    }

    public function test_too_few_records_give_no_forecast(): void
    {
        $this->assertSame(['no_records', null, '0.00'], array_values(array_slice($this->forecast(), 0, 3)));

        // One month that starts in the middle does not show a usual month.
        $this->pay($this->account, 'Shop', 'Groceries', '100.00', ['2026-05-10', '2026-05-30']);
        $this->assertSame('too_short', $this->forecast()['problem']);
        $this->pay($this->account, 'Shop', 'Groceries', '100.00', ['2026-05-03']);
        $this->assertNull($this->forecast()['problem']);
    }

    public function test_wrong_input_and_other_users_are_refused(): void
    {
        $this->getJson('/api/forecast?months=5')->assertUnprocessable();
        $id = $this->plan();
        $body = ['name' => 'Bonus', 'direction' => 'in', 'amount' => '9000', 'month' => '2026-07', 'is_monthly' => false];

        foreach ([['name' => ''], ['direction' => 'up'], ['amount' => '0'], ['amount' => '1.001'], ['month' => '2026-13'], ['is_monthly' => null]] as $wrong) {
            $this->postJson('/api/forecast/planned', [...$body, ...$wrong])->assertUnprocessable()->assertJsonValidationErrors(array_key_first($wrong));
        }

        $this->actingAs($this->registeredUser());
        $this->assertSame([], $this->forecast()['planned']);
        $this->patchJson("/api/forecast/planned/{$id}", $body)->assertNotFound();
        $this->deleteJson("/api/forecast/planned/{$id}")->assertNotFound();
    }
}
