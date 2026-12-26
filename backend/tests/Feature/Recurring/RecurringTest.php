<?php

namespace Tests\Feature\Recurring;

use App\Enums\RecurringStatus;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Recurring\RecurringService;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class RecurringTest extends TestCase
{
    use ImportsStatements, MakesPayments;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
        $this->actingAs($this->user);
    }

    /** @param list<string> $dates */
    private function item(string $shop, string $category, string $amount, array $dates, RecurringStatus $status = RecurringStatus::Active): RecurringItem
    {
        $merchant = $this->pay($this->account, $shop, $category, $amount, $dates);
        app(RecurringService::class)->refresh($this->user);
        $item = RecurringItem::where('merchant_id', $merchant->id)->sole();
        $item->update(['status' => $status]);

        return $item;
    }

    public function test_the_list_adds_up_only_active_items_for_an_average_month(): void
    {
        $this->item('Films', 'Subscriptions', '199.00', ['2026-04-10', '2026-05-10']);
        $this->item('Cover', 'Insurance', '12000.00', ['2025-04-20', '2026-04-20']);
        $this->item('Funds', 'Mutual funds', '5000.00', ['2026-04-05', '2026-05-05'], RecurringStatus::Suggested);
        $this->item('Gym', 'Personal care', '800.00', ['2026-03-01', '2026-04-01', '2026-05-01'], RecurringStatus::Ended);

        $this->getJson('/api/recurring')
            ->assertOk()
            ->assertJsonPath('meta.monthly_total', '1199.00')
            ->assertJsonPath('data.*.merchant.name', ['Funds', 'Cover', 'Gym', 'Films'])
            ->assertJsonPath('data.3.amount', '199.00')
            ->assertJsonPath('data.3.next_date', '2026-06-10')
            ->assertJsonPath('data.3.missed_date', null)
            ->assertJsonPath('data.1.monthly_amount', '1000.00');
    }

    public function test_a_payment_is_missed_only_when_a_statement_reaches_past_its_date(): void
    {
        $this->item('Films', 'Subscriptions', '199.00', ['2026-04-10', '2026-05-10']);
        $this->pay($this->account, 'Cafe', 'Eating out', '100.00', ['2026-06-14']);
        $this->getJson('/api/recurring')->assertJsonPath('data.0.next_date', '2026-06-10')->assertJsonPath('data.0.missed_date', null);

        $this->pay($this->account, 'Cafe', 'Eating out', '100.00', ['2026-06-20']);
        $this->app->forgetScopedInstances();
        $this->getJson('/api/recurring')->assertJsonPath('data.0.next_date', '2026-07-10')->assertJsonPath('data.0.missed_date', '2026-06-10');
    }

    public function test_looking_again_uses_the_categories_of_now(): void
    {
        $this->pay($this->account, 'Films', 'Uncategorized', '199.00', ['2026-04-10', '2026-05-10']);
        $this->postJson('/api/recurring/refresh')->assertOk()->assertJsonCount(0, 'data');

        $category = $this->user->ledgerAccounts()->where('name', 'Subscriptions')->sole();
        $this->patchJson('/api/transactions', ['ids' => BankTransaction::pluck('id')->all(), 'category_id' => $category->id])->assertOk();

        $this->postJson('/api/recurring/refresh')->assertJsonPath('data.0.kind', 'subscription')->assertJsonPath('data.0.status', 'suggested');
    }

    public function test_nobody_sees_another_users_items(): void
    {
        $this->item('Films', 'Subscriptions', '199.00', ['2026-04-10', '2026-05-10']);
        $this->actingAs($this->registeredUser());

        $this->getJson('/api/recurring')->assertJsonCount(0, 'data')->assertJsonPath('meta.monthly_total', '0.00');
    }

    public function test_answering_a_suggestion_and_changing_an_item(): void
    {
        $item = $this->item('Films', 'Subscriptions', '1200.00', ['2026-04-10', '2026-05-10'], RecurringStatus::Suggested);

        $this->patchJson("/api/recurring/{$item->id}", ['status' => 'active', 'kind' => 'bill', 'frequency' => 'quarterly'])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.kind', 'bill')
            ->assertJsonPath('data.monthly_amount', '400.00');

        $this->patchJson("/api/recurring/{$item->id}", ['status' => 'suggested'])->assertUnprocessable();
        $this->patchJson("/api/recurring/{$item->id}", ['frequency' => 'hourly'])->assertUnprocessable();
        $this->actingAs($this->registeredUser())->patchJson("/api/recurring/{$item->id}", ['status' => 'ended'])->assertNotFound();
    }

    public function test_one_payment_can_start_an_item(): void
    {
        $this->pay($this->account, 'Cover', 'Insurance', '12000.00', ['2026-04-20']);
        $this->pay($this->account, 'Card', 'Credit cards', '100.00', ['2026-04-20']);
        [$cover, $card] = BankTransaction::orderBy('id')->pluck('id')->all();

        $this->getJson('/api/transactions')->assertJsonPath('data.*.can_repeat', [false, true])->assertJsonPath('data.*.repeats', [null, null]);
        $this->postJson('/api/recurring', ['transaction_id' => $cover, 'frequency' => 'yearly'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.kind', 'bill')
            ->assertJsonPath('data.next_date', '2027-04-20');
        $this->getJson('/api/transactions')->assertJsonPath('data.*.repeats', [null, 'yearly']);

        $this->postJson('/api/recurring', ['transaction_id' => $cover, 'frequency' => 'yearly'])->assertConflict();
        $this->postJson('/api/recurring', ['transaction_id' => $card, 'frequency' => 'monthly'])->assertConflict();
        $this->actingAs($this->registeredUser())->postJson('/api/recurring', ['transaction_id' => $cover, 'frequency' => 'yearly'])->assertNotFound();
    }

    public function test_starting_from_a_suggested_payment_keeps_one_item(): void
    {
        $item = $this->item('Films', 'Subscriptions', '199.00', ['2026-04-10', '2026-05-10'], RecurringStatus::Suggested);

        $this->postJson('/api/recurring', ['transaction_id' => $item->payments()->first()->id, 'frequency' => 'monthly'])->assertCreated();

        $this->assertSame([$item->id], RecurringItem::where('status', RecurringStatus::Active)->pluck('id')->all());
        $this->assertSame(1, RecurringItem::count());
    }

    public function test_the_calendar_shows_what_was_paid_and_what_is_due(): void
    {
        $this->item('Films', 'Subscriptions', '199.00', ['2026-04-10', '2026-05-10']);
        $this->item('Dull', 'Subscriptions', '50.00', ['2026-04-11', '2026-05-11'], RecurringStatus::Dismissed);

        $this->getJson('/api/recurring/calendar?from=2026-05-01&to=2026-06-30')->assertOk()->assertJson(['data' => [
            ['name' => 'Films', 'date' => '2026-05-10', 'amount' => '199.00', 'is_paid' => true],
            ['name' => 'Films', 'date' => '2026-06-10', 'amount' => '199.00', 'is_paid' => false],
        ]])->assertJsonCount(2, 'data');
    }
}
