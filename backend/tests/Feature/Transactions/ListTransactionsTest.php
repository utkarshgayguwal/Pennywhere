<?php

namespace Tests\Feature\Transactions;

use App\Models\BankAccount;
use App\Models\LedgerAccount;
use App\Models\User;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class ListTransactionsTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
    }

    private function category(string $name): LedgerAccount
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole();
    }

    private function confirmedApril(): void
    {
        $import = $this->import($this->account, $this->aprilRows());
        $this->patchJson("/api/imports/{$import->id}/transactions/{$import->transactions()->first()->id}", ['category_id' => $this->category('Mess')->id]);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
    }

    public function test_it_lists_only_my_own_rows_that_are_in_the_ledger(): void
    {
        $other = $this->registeredUser();
        $this->postJson("/api/imports/{$this->import($this->sbiAccount($other), $this->aprilRows())->id}/confirm")->assertOk();
        $import = $this->import($this->account, $this->aprilRows());
        $this->getJson('/api/transactions')->assertOk()->assertJsonPath('meta.total', 0)->assertJsonPath('meta.money_in', '0.00');

        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $this->getJson('/api/transactions')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.money_in', '50000.00')
            ->assertJsonPath('meta.money_out', '4250.00')
            ->assertJsonPath('data.0.date', '2026-04-04')
            ->assertJsonPath('data.3.account.id', $this->account->id)
            ->assertJsonPath('data.3.is_transfer', false);
    }

    #[TestWith(['search=samplecafe', 1])]
    #[TestWith(['search=%25', 0])]
    #[TestWith(['from=2026-04-02&to=2026-04-03', 1])]
    #[TestWith(['to=2026-04-01', 1])]
    #[TestWith(['direction=in', 1])]
    #[TestWith(['min_amount=250&max_amount=2000', 3])]
    #[TestWith(['kind=expense', 1])]
    #[TestWith(['kind=income', 1])]
    #[TestWith(['needs_review=1', 1])]
    #[TestWith(['needs_review=0', 4])]
    #[TestWith(['search=&from=&category_id=', 4])]
    public function test_each_filter(string $query, int $count): void
    {
        $this->confirmedApril();

        $this->getJson("/api/transactions?{$query}")->assertOk()->assertJsonPath('meta.total', $count);
    }

    public function test_a_category_includes_its_sub_categories(): void
    {
        $this->confirmedApril();

        foreach (['Food' => 1, 'Mess' => 1, 'Groceries' => 0, 'Cash' => 2] as $name => $count) {
            $this->getJson("/api/transactions?category_id={$this->category($name)->id}")->assertJsonPath('meta.total', $count);
        }
    }

    public function test_account_shop_and_sorting(): void
    {
        $this->confirmedApril();
        $cafe = $this->user->merchants()->sole();
        $cafe->update(['name' => 'Office cafe']);

        $this->getJson("/api/transactions?merchant_id={$cafe->id}")->assertJsonPath('meta.total', 1);
        $this->getJson('/api/transactions?search=office')->assertJsonPath('data.0.merchant.name', 'Office cafe');
        $this->getJson("/api/transactions?account_id={$this->sbiAccount($this->user)->id}")->assertJsonPath('meta.total', 0);
        $this->getJson('/api/transactions?sort=-amount')->assertJsonPath('data.0.amount', '50000.00');
        $this->getJson('/api/transactions?sort=date')->assertJsonPath('data.0.date', '2026-04-01');
    }

    #[TestWith(['sort=name'])]
    #[TestWith(['from=01/04/2026'])]
    #[TestWith(['min_amount=1.234'])]
    #[TestWith(['kind=bank'])]
    public function test_wrong_filters_are_refused(string $query): void
    {
        $this->actingAs($this->user)->getJson("/api/transactions?{$query}")->assertUnprocessable();
    }
}
