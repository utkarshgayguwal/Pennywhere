<?php

namespace Tests\Feature\Transactions;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\User;
use App\Services\Ledger\GeneralLedger;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class SplitTest extends TestCase
{
    use ImportsStatements;

    private const array BILL = ['01/04/2026', '01/04/2026', 'WDL TFR UPI/DR/400000000001/SAMPLE STORE/YESB/paytmqr1@ok/UPI', '1,000.00', null, '9,000.00'];

    private const array REFUND = ['05/04/2026', '05/04/2026', 'DEP TFR UPI/CR/400000000001/SAMPLE STORE/YESB/paytmqr1@ok/UPI', null, '1,000.00', '10,000.00'];

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
    }

    private function confirmed(array ...$rows): BankTransaction
    {
        $this->postJson("/api/imports/{$this->import($this->account, $rows)->id}/confirm")->assertOk();

        return BankTransaction::where('narration', 'like', '%UPI/DR%')->orderBy('id')->firstOrFail();
    }

    private function category(string $name): int
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole()->id;
    }

    /** @param array<string, string> $parts category => amount */
    private function split(BankTransaction $row, array $parts): TestResponse
    {
        return $this->putJson("/api/transactions/{$row->id}/split", ['parts' => array_map(
            fn (string $name, string $amount) => ['category_id' => $this->category($name), 'amount' => $amount],
            array_keys($parts), $parts,
        )]);
    }

    /** @param array<string, string> $expected category => balance */
    private function assertBalances(array $expected): void
    {
        $books = app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31');
        $this->assertSame($books['total_debit'], $books['total_credit']);
        $rows = collect($books['accounts'])->keyBy('id');

        foreach ($expected as $name => $balance) {
            $this->assertSame($balance, $rows[$this->category($name)]['debit'] ?? '0.00', $name);
        }
    }

    public function test_each_part_counts_in_its_own_category(): void
    {
        $row = $this->confirmed(self::BILL);

        $this->split($row, ['Groceries' => '699.50', 'Rent' => '300.5'])->assertOk()->assertJson(['data' => [
            'amount' => '1000.00',
            'category' => ['name' => 'Groceries'],
            'parts' => [
                ['category' => ['name' => 'Groceries'], 'amount' => '699.50'],
                ['category' => ['name' => 'Rent'], 'amount' => '300.50'],
            ],
        ]]);

        $this->assertBalances(['Groceries' => '699.50', 'Rent' => '300.50', 'Uncategorized' => '0.00']);
        $this->getJson('/api/dashboard/widgets/spent?from=2026-04-01&to=2026-04-30')->assertJsonPath('data.amount', '1000.00');
        $this->getJson("/api/imports/{$row->statement_import_id}/transactions")->assertJsonPath('data.0.category.name', 'Groceries and Rent');
        $this->assertNull($row->fresh()->merchant->default_ledger_account_id);
    }

    public function test_a_list_of_one_category_adds_up_only_its_part(): void
    {
        $row = $this->confirmed(self::BILL);
        $this->split($row, ['Groceries' => '700', 'Uncategorized' => '300'])->assertOk();

        foreach (['' => '1000.00', 'kind=expense' => '1000.00', "category_id={$this->category('Food')}" => '700.00', 'needs_review=1' => '300.00', 'needs_review=0' => '1000.00'] as $query => $total) {
            $this->getJson("/api/transactions?{$query}")
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.amount', '1000.00')
                ->assertJsonPath('meta.money_out', $total);
        }

        $this->getJson("/api/transactions?category_id={$this->category('Rent')}")->assertJsonCount(0, 'data');
    }

    public function test_it_can_be_divided_again_or_put_under_one_category(): void
    {
        $row = $this->confirmed(self::BILL);
        $this->split($row, ['Groceries' => '700', 'Rent' => '300'])->assertOk();
        $this->split($row, ['Groceries' => '500', 'Rent' => '300', 'Fuel' => '200'])->assertOk()->assertJsonCount(3, 'data.parts');
        $this->assertBalances(['Groceries' => '500.00', 'Rent' => '300.00', 'Fuel' => '200.00']);

        $this->split($row, ['Fuel' => '1000'])->assertOk()->assertJsonCount(0, 'data.parts')->assertJsonPath('data.category.name', 'Fuel');
        $this->assertBalances(['Groceries' => '0.00', 'Rent' => '0.00', 'Fuel' => '1000.00']);
        $this->patchJson("/api/transactions/{$row->id}", ['category_id' => $this->category('Rent')])->assertOk();
    }

    public function test_a_refund_is_divided_like_its_payment(): void
    {
        $row = $this->confirmed(self::BILL, self::REFUND);
        $this->split($row, ['Groceries' => '700', 'Rent' => '300'])->assertOk();

        $this->assertBalances(['Groceries' => '0.00', 'Rent' => '0.00', 'Uncategorized' => '0.00']);
    }

    public function test_a_refund_that_comes_later_is_divided_too(): void
    {
        $row = $this->confirmed(self::BILL);
        $this->split($row, ['Groceries' => '700', 'Rent' => '300'])->assertOk();
        $this->confirmed(self::REFUND);

        $this->assertBalances(['Groceries' => '0.00', 'Rent' => '0.00', 'Uncategorized' => '0.00']);
    }

    public function test_merging_two_of_its_categories_joins_the_parts(): void
    {
        $row = $this->confirmed(self::BILL);
        $this->split($row, ['Groceries' => '700', 'Fuel' => '200', 'Rent' => '100'])->assertOk();
        $this->postJson("/api/categories/{$this->category('Fuel')}/merge", ['into_id' => $this->category('Groceries')])->assertOk();

        $this->getJson('/api/transactions')->assertJsonCount(2, 'data.0.parts')->assertJsonPath('data.0.parts.0.amount', '900.00');
        $this->assertBalances(['Groceries' => '900.00', 'Rent' => '100.00']);
    }

    public function test_wrong_parts_are_refused(): void
    {
        $row = $this->confirmed(self::BILL);

        $this->split($row, ['Groceries' => '700', 'Rent' => '299.99'])->assertJsonValidationErrors('parts');
        $this->split($row, ['Groceries' => '1000', 'Rent' => '0'])->assertJsonValidationErrors('parts.1.amount');
        $this->split($row, ['Groceries' => '1100', 'Rent' => '-100'])->assertJsonValidationErrors('parts.1.amount');
        $this->split($row, [])->assertJsonValidationErrors('parts');
        $twice = ['category_id' => $this->category('Rent'), 'amount' => '500'];
        $this->putJson("/api/transactions/{$row->id}/split", ['parts' => [$twice, $twice]])->assertJsonValidationErrors('parts.0.category_id');
        $this->putJson("/api/transactions/{$row->id}/split", ['parts' => [['category_id' => $this->account->ledger_account_id, 'amount' => '1000']]])
            ->assertJsonValidationErrors('parts.0.category_id');
        $this->assertBalances(['Uncategorized' => '1000.00']);
    }

    public function test_what_needs_one_category_is_refused_while_split(): void
    {
        $row = $this->confirmed(self::BILL);
        $this->split($row, ['Groceries' => '700', 'Rent' => '300'])->assertOk();

        $this->patchJson("/api/transactions/{$row->id}", ['category_id' => $this->category('Rent')])->assertConflict();
        $this->postJson("/api/transactions/{$row->id}/transfer", ['bank_account_id' => $this->sbiAccount($this->user)->id])->assertConflict();
        $this->assertBalances(['Groceries' => '700.00', 'Rent' => '300.00']);
    }

    public function test_a_transfer_cannot_be_split(): void
    {
        $row = $this->confirmed(self::BILL);
        $this->postJson("/api/transactions/{$row->id}/transfer", ['bank_account_id' => $this->sbiAccount($this->user)->id])->assertOk();

        $this->split($row, ['Groceries' => '700', 'Rent' => '300'])->assertConflict();
    }

    public function test_an_entry_and_its_row_stay_together_while_split(): void
    {
        $this->actingAs($this->user);
        $entry = $this->postJson('/api/entries', [
            'direction' => 'out', 'amount' => '1000', 'date' => '2026-04-01', 'description' => 'Big shop',
            'account_id' => $this->account->ledger_account_id, 'category_id' => $this->category('Groceries'),
        ])->assertCreated()->json('data.id');
        $row = $this->confirmed(self::BILL);
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $row->id])->assertOk();

        $this->split($row->fresh(), ['Groceries' => '700', 'Rent' => '300'])->assertOk()->assertJsonPath('data.entry.description', 'Big shop');
        $this->deleteJson("/api/entries/{$entry}/match")->assertConflict();
        $this->split($row->fresh(), ['Groceries' => '1000'])->assertOk();
        $this->deleteJson("/api/entries/{$entry}/match")->assertOk();
    }

    public function test_a_closed_month_stays_as_it_is_and_a_reopened_one_lists_the_split(): void
    {
        $row = $this->confirmed(self::BILL);
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $this->split($row, ['Groceries' => '700', 'Rent' => '300'])->assertConflict();
        $this->assertBalances(['Uncategorized' => '1000.00']);

        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Split a bill'])->assertOk();
        $this->split($row, ['Groceries' => '700', 'Rent' => '300'])->assertOk();
        $history = collect($this->getJson('/api/months/2026-04')->json('data.history'))->firstWhere('action', 'payment_split');
        $this->assertEquals(['from' => 'Uncategorized', 'to' => 'Groceries and Rent'], $history['changes']);
    }

    public function test_only_my_own_payment(): void
    {
        $row = $this->confirmed(self::BILL);
        $parts = ['parts' => [['category_id' => $this->category('Rent'), 'amount' => '1000']]];

        $this->actingAs($this->registeredUser())->putJson("/api/transactions/{$row->id}/split", $parts)->assertNotFound();
    }
}
