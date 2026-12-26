<?php

namespace Tests\Feature\Loans;

use App\Models\User;
use Tests\TestCase;

class LoanTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-21 12:00:00');
        $this->user = $this->registeredUser();
        $this->actingAs($this->user);
    }

    /** @param array<string, mixed> $changes */
    private function body(array $changes = []): array
    {
        return ['name' => 'Bike', 'owed_amount' => '10000', 'owed_on' => '2026-06-21', 'yearly_rate' => '12', 'emi' => '5000', 'emi_day' => 5, ...$changes];
    }

    /** @param array<string, mixed> $changes */
    private function add(array $changes = []): int
    {
        return $this->postJson('/api/loans', $this->body($changes))->assertCreated()->json('data.id');
    }

    public function test_a_loan_is_paid_back_month_by_month(): void
    {
        $id = $this->add();

        // Interest of 1% a month: 100.00, then 51.00 on 5,100.00, then 1.51 on 151.00.
        $this->getJson('/api/loans')->assertOk()->assertJsonPath('data.total', '10000.00')->assertJsonPath('data.loans.0', [
            'id' => $id, 'name' => 'Bike', 'owed_amount' => '10000.00', 'yearly_rate' => '12.000', 'emi' => '5000.00', 'emi_day' => 5,
            'owed_on' => '2026-06-21', 'owed' => '10000.00', 'next_due' => '2026-07-05', 'next_interest' => '100.00',
            'plan' => [
                'months' => 3, 'end' => '2026-09-05', 'interest' => '152.51', 'paid' => '10152.51',
                'years' => [['year' => 2026, 'paid' => '10152.51', 'interest' => '152.51', 'owed' => '0.00']],
            ],
        ]);
    }

    public function test_what_is_owed_goes_down_with_each_emi(): void
    {
        $this->add();

        foreach (['2026-07-04' => '10000.00', '2026-07-05' => '5100.00', '2026-08-31' => '151.00', '2026-09-05' => '0.00'] as $day => $owed) {
            $this->travelTo("{$day} 12:00:00");
            $this->getJson('/api/loans')->assertJsonPath('data.loans.0.owed', $owed)->assertJsonPath('data.total', $owed);
        }

        $this->getJson('/api/loans')->assertJsonPath('data.monthly', '0.00')->assertJsonPath('data.loans.0.next_due', null)
            ->assertJsonPath('data.loans.0.plan', ['months' => 0, 'end' => null, 'interest' => '0.00', 'paid' => '0.00', 'years' => []]);
    }

    public function test_it_agrees_with_the_usual_emi_formula(): void
    {
        // 5 lakh at 9% for 5 years has an EMI of 10,379.18.
        $this->add(['owed_amount' => '500000', 'yearly_rate' => '9', 'emi' => '10379.18', 'emi_day' => 31]);
        $plan = $this->getJson('/api/loans')->json('data.loans.0.plan');

        // The first EMI is on 30 June, because June has no 31st. A few paise of rounding can need one more month.
        $this->assertContains($plan['months'], [60, 61]);
        $this->assertStringStartsWith('12275', $plan['interest']);
        $this->assertSame([2026, 2027, 2028, 2029, 2030, 2031], array_column($plan['years'], 'year'));
    }

    public function test_paying_extra_saves_time_and_interest(): void
    {
        $id = $this->add();
        $plan = fn (array $body) => $this->postJson("/api/loans/{$id}/plan", $body)->assertOk()->json('data');
        $pick = fn (array $data) => [$data['months'], $data['end'], $data['interest'], $data['months_saved'], $data['interest_saved'], $data['once']];

        // 6,000 a month: 100.00 on 10,000.00, then 41.00 on 4,100.00.
        $this->assertSame([2, '2026-08-05', '141.00', 1, '11.51', '0.00'], $pick($plan(['extra' => '1000'])));
        // 5,000 now: 50.00 on 5,000.00, then 0.50 on 50.00.
        $this->assertSame([2, '2026-08-05', '50.50', 1, '102.01', '5000.00'], $pick($plan(['once' => '5000'])));
        // Never more than is owed.
        $this->assertSame([0, null, '0.00', 3, '152.51', '10000.00'], $pick($plan(['extra' => null, 'once' => '99999'])));
        $this->assertSame([3, '2026-09-05', '152.51', 0, '0.00', '0.00'], $pick($plan([])));

        $this->postJson("/api/loans/{$id}/plan", ['extra' => '-1'])->assertUnprocessable();
        $this->getJson('/api/loans')->assertJsonPath('data.loans.0.owed', '10000.00');
    }

    public function test_the_dashboard_shows_the_loans_that_are_not_paid_back(): void
    {
        $id = $this->add();
        $this->add(['name' => 'Paid back', 'owed_on' => '2026-01-01']);

        $url = '/api/dashboard/widgets/loans?from=2025-01-01&to=2025-01-31';
        $this->getJson($url)->assertOk()->assertJsonPath('data', [
            'total' => '10000.00', 'monthly' => '5000.00', 'items' => [['id' => $id, 'name' => 'Bike', 'owed' => '10000.00', 'end' => '2026-09-05']],
        ]);
        $this->actingAs($this->registeredUser())->getJson($url)->assertJsonPath('data.items', []);
    }

    public function test_a_loan_without_interest(): void
    {
        $this->add(['yearly_rate' => '0', 'emi' => '2500']);
        $this->getJson('/api/loans')->assertJsonPath('data.loans.0.plan.months', 4)->assertJsonPath('data.loans.0.plan.interest', '0.00');
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach ([['name' => ''], ['owed_amount' => '0'], ['owed_on' => '2026-06-22'], ['yearly_rate' => '-1'], ['yearly_rate' => '101'], ['emi' => '1.001'], ['emi_day' => 32]] as $wrong) {
            $this->postJson('/api/loans', $this->body($wrong))->assertUnprocessable()->assertJsonValidationErrors(array_key_first($wrong));
        }

        // The interest is 100.00 a month, so nothing would ever be paid back.
        $this->postJson('/api/loans', $this->body(['emi' => '100']))->assertUnprocessable()->assertJsonValidationErrors(['emi' => '₹100.00']);
        $this->postJson('/api/loans', $this->body(['owed_amount' => '141666700', 'emi' => '14000']))->assertJsonValidationErrors(['emi' => '₹14,16,667.00']);
    }

    public function test_a_loan_can_be_changed_and_removed_only_by_its_owner(): void
    {
        $id = $this->add();
        $this->patchJson("/api/loans/{$id}", $this->body(['name' => 'Scooter', 'emi' => '6000']))->assertOk();
        $this->getJson('/api/loans')->assertJsonPath('data.loans.0.name', 'Scooter')->assertJsonPath('data.monthly', '6000.00');

        $this->actingAs($this->registeredUser());
        $this->getJson('/api/loans')->assertJsonCount(0, 'data.loans');
        $this->patchJson("/api/loans/{$id}", $this->body())->assertNotFound();
        $this->deleteJson("/api/loans/{$id}")->assertNotFound();
        $this->postJson("/api/loans/{$id}/plan", [])->assertNotFound();

        $this->actingAs($this->user)->deleteJson("/api/loans/{$id}")->assertNoContent();
        $this->getJson('/api/loans')->assertJsonCount(0, 'data.loans');
    }
}
