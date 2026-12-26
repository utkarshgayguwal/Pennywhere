<?php

namespace Tests\Feature\Transactions;

use App\Models\BankAccount;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Ledger\GeneralLedger;
use App\Services\Reconciliation\BankBalanceCheck;
use App\Services\Reports\Period;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class ManualEntryTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->bank = $this->sbiAccount($this->user);
        $this->actingAs($this->user);
    }

    private function account(string $name): int
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole()->id;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed> vegetables for ₹200 in cash
     */
    private function data(array $changes = []): array
    {
        return [
            'direction' => 'out', 'amount' => '200', 'date' => '2026-04-10', 'description' => 'Vegetables',
            'account_id' => $this->account('Cash'), 'category_id' => $this->account('Groceries'), ...$changes,
        ];
    }

    /** @param array<string, mixed> $changes */
    private function add(array $changes = []): TestResponse
    {
        return $this->postJson('/api/entries', $this->data($changes));
    }

    private function balance(int $account): string
    {
        $row = collect(app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31')['accounts'])->firstWhere('id', $account);

        return $row === null ? '0.00' : ($row['debit'] ?? "-{$row['credit']}");
    }

    private function assertSpent(string $amount): void
    {
        $this->getJson('/api/dashboard/widgets/spent?from=2026-04-01&to=2026-04-30')->assertJsonPath('data.amount', $amount);
        $balances = app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31');
        $this->assertSame($balances['total_debit'], $balances['total_credit']);
    }

    public function test_cash_spending_counts_and_leaves_the_cash_account(): void
    {
        $this->add()->assertCreated()->assertJson(['data' => [
            'by_hand' => true, 'date' => '2026-04-10', 'narration' => 'Vegetables', 'direction' => 'out', 'amount' => '200.00',
            'account' => ['nickname' => 'Cash'], 'category' => ['name' => 'Groceries'],
        ]]);

        $this->assertSame(['200.00', '-200.00'], [$this->balance($this->account('Groceries')), $this->balance($this->account('Cash'))]);
        $this->assertSpent('200.00');
    }

    public function test_money_received_and_money_only_moved(): void
    {
        $this->add(['direction' => 'in', 'category_id' => $this->account('Other income')])->assertCreated()->assertJsonPath('data.direction', 'in');
        // Cash paid into the bank.
        $this->add(['direction' => 'in', 'account_id' => $this->bank->ledger_account_id, 'category_id' => $this->account('Cash'), 'amount' => '50.5'])
            ->assertCreated()->assertJsonPath('data.amount', '50.50');

        $this->assertSame(['149.50', '50.50'], [$this->balance($this->account('Cash')), $this->balance($this->bank->ledger_account_id)]);
        $this->assertSpent('0.00');
    }

    public function test_everything_in_an_entry_can_change_and_it_can_be_deleted(): void
    {
        $id = $this->add()->json('data.id');

        $this->patchJson("/api/entries/{$id}", $this->data(['amount' => '80.25', 'date' => '2026-04-11', 'description' => 'Bus', 'category_id' => $this->account('Transport')]))
            ->assertOk()->assertJson(['data' => ['id' => $id, 'date' => '2026-04-11', 'narration' => 'Bus', 'amount' => '80.25', 'category' => ['name' => 'Transport']]]);
        $this->assertSpent('80.25');

        $this->deleteJson("/api/entries/{$id}")->assertNoContent();
        $this->assertSpent('0.00');
        $this->assertSame(0, JournalEntry::count());
    }

    public function test_the_transaction_list_shows_entries_among_the_rows_of_the_bank(): void
    {
        $this->postJson("/api/imports/{$this->import($this->bank, $this->aprilRows())->id}/confirm")->assertOk();
        $this->add(['date' => '2026-04-03'])->assertCreated();
        $this->add(['account_id' => $this->bank->ledger_account_id, 'direction' => 'in', 'amount' => '70000', 'category_id' => $this->account('Salary'), 'description' => 'Bonus'])->assertCreated();

        $list = $this->getJson('/api/transactions')->assertOk()->assertJsonPath('meta.total', 6)
            ->assertJsonPath('meta.money_in', '120000.00')->assertJsonPath('meta.money_out', '4450.00')->json('data');
        $this->assertSame([true, false, false, true, false, false], array_column($list, 'by_hand'));
        $this->assertSame('70000.00', $this->getJson('/api/transactions?sort=-amount')->json('data.0.amount'));

        $cash = $this->account('Cash');
        foreach ([
            'by_hand=1' => 2, 'search=veget' => 1, 'search=bonus' => 1, 'from=2026-04-04' => 3, 'to=2026-04-03' => 3, "account_id={$this->bank->id}" => 5,
            "account_id={$this->bank->id}&by_hand=1" => 1, 'direction=in&by_hand=1' => 1, 'min_amount=200.01&by_hand=1' => 1, 'max_amount=200&by_hand=1' => 1,
            "category_id={$cash}" => 3, "category_id={$this->account('Food')}" => 1, 'kind=income&by_hand=1' => 1, 'needs_review=1&by_hand=1' => 0, 'transfers=1' => 0, "merchant_id={$this->user->merchants()->sole()->id}" => 1,
        ] as $query => $count) {
            $this->assertCount($count, $this->getJson("/api/transactions?{$query}")->assertOk()->json('data'), $query);
        }

        $this->add(['amount' => '900', 'description' => 'New chair']);
        $this->getJson('/api/dashboard/widgets/money_story?from=2026-04-01&to=2026-04-30')
            ->assertJsonPath('data.largest_payment', ['name' => 'New chair', 'date' => '2026-04-10', 'amount' => '900.00']);
        $this->actingAs($this->registeredUser())->getJson('/api/transactions')->assertJsonCount(0, 'data');
    }

    public function test_wrong_input_is_refused(): void
    {
        $other = $this->registeredUser();
        $theirs = $other->ledgerAccounts()->where('name', 'Cash')->sole()->id;

        foreach ([
            ['amount' => ['0', '-5', '1.234', 'abc', null]],
            ['date' => ['10/04/2026', '1999-12-31', Period::today()->addDay()->toDateString()]],
            ['description' => ['', str_repeat('a', 201)]],
            ['direction' => ['sideways']],
            ['account_id' => [$theirs, $this->account('Groceries'), $this->account('Bank accounts')]],
            ['category_id' => [$theirs, $this->account('Cash'), $this->bank->ledger_account_id, $this->account('Opening balances')]],
        ] as $case) {
            foreach (reset($case) as $value) {
                $this->add([key($case) => $value])->assertUnprocessable()->assertJsonValidationErrorFor(key($case));
            }
        }

        $this->assertSame(0, JournalEntry::count());
        $this->add(['date' => Period::today()->toDateString()])->assertCreated();
    }

    public function test_only_my_own_entries_and_never_those_of_a_statement(): void
    {
        $this->postJson("/api/imports/{$this->import($this->bank, $this->aprilRows())->id}/confirm")->assertOk();
        $imported = JournalEntry::firstOrFail()->id;
        $mine = $this->add()->json('data.id');

        $this->deleteJson("/api/entries/{$imported}")->assertNotFound();
        $this->patchJson("/api/entries/{$imported}", $this->data())->assertNotFound();
        $this->actingAs($this->registeredUser());
        $this->deleteJson("/api/entries/{$mine}")->assertNotFound();
    }

    public function test_a_closed_month_stays_as_it_is_and_later_changes_are_listed(): void
    {
        $this->add(['date' => '2026-04-01'])->assertCreated();
        $id = $this->add()->json('data.id');
        $this->postJson('/api/months/2026-04/close')->assertOk();

        $this->add()->assertConflict();
        $this->add(['date' => '2026-05-01'])->assertCreated();
        $this->patchJson("/api/entries/{$id}", $this->data(['date' => '2026-05-01']))->assertConflict();
        $this->deleteJson("/api/entries/{$id}")->assertConflict();

        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Forgot one'])->assertOk();
        $this->patchJson("/api/entries/{$id}", $this->data(['amount' => '90']))->assertOk();
        $this->deleteJson("/api/entries/{$id}")->assertNoContent();

        $history = $this->getJson('/api/months/2026-04')->json('data.history');
        $this->assertSame(['entry_removed', 'entry_changed'], array_slice(array_column($history, 'action'), 0, 2));
        $this->assertEquals(['description' => 'Vegetables', 'amount' => '90.00'], $history[0]['changes']);
    }

    public function test_a_bank_payment_from_before_the_first_statement_is_part_of_the_opening_balance(): void
    {
        $this->postJson("/api/imports/{$this->import($this->bank, $this->aprilRows())->id}/confirm")->assertOk();
        $difference = fn () => app(BankBalanceCheck::class)->at($this->user, Period::month('2026-04')->to)[0]['difference'];

        $id = $this->add(['account_id' => $this->bank->ledger_account_id, 'date' => '2026-03-20'])->assertCreated()->json('data.id');
        $this->assertSame('0.00', $difference());
        // Inside the statement, but the bank does not show it.
        $this->patchJson("/api/entries/{$id}", $this->data(['account_id' => $this->bank->ledger_account_id]))->assertOk();
        $this->assertSame('-200.00', $difference());
        $this->deleteJson("/api/entries/{$id}")->assertNoContent();
        $this->assertSame('0.00', $difference());
    }
}
