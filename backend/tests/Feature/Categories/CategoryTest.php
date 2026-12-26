<?php

namespace Tests\Feature\Categories;

use App\Enums\AccountType;
use App\Enums\EntrySource;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->actingAs($this->user);
    }

    private function category(string $name): LedgerAccount
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole();
    }

    public function test_the_list_holds_categories_and_investments_but_no_other_accounts(): void
    {
        $names = collect($this->getJson('/api/categories')->assertOk()->json('data'))->pluck('kind', 'name');

        $this->assertSame('expense', $names['Groceries']);
        $this->assertSame('income', $names['Salary']);
        $this->assertSame('investment', $names['Mutual funds']);
        $this->assertFalse($names->has('Bank accounts'));
        $this->assertFalse($names->has('Opening balances'));
    }

    public function test_mess_is_a_starter_category_under_food(): void
    {
        $this->assertSame('Food', $this->category('Mess')->parent->name);
    }

    public function test_allowance_is_income_and_users_from_before_it_get_it_once(): void
    {
        $this->assertSame(AccountType::Income, $this->category('Allowance')->type);
        $this->category('Allowance')->delete();

        $migration = require database_path('migrations/2026_12_26_200000_add_allowance_category_to_existing_users.php');
        $migration->up();
        $migration->up();

        $this->assertSame(['4050', AccountType::Income], [$this->category('Allowance')->code, $this->category('Allowance')->type]);
    }

    public function test_choices_add_cash_and_cards_but_leave_out_bank_accounts_and_archived_ones(): void
    {
        $this->postJson("/api/categories/{$this->category('Travel')->id}/archive");

        $groups = collect($this->getJson('/api/category-choices')->assertOk()->json('data'))->pluck('group', 'name');

        $this->assertSame('expense', $groups['Groceries']);
        $this->assertSame('investment', $groups['Stocks']);
        $this->assertSame('moved', $groups['Cash']);
        $this->assertSame('moved', $groups['Credit cards']);
        $this->assertFalse($groups->has('Bank accounts') || $groups->has('Opening balances') || $groups->has('Travel'));
    }

    public function test_adding_a_sub_category(): void
    {
        $this->postJson('/api/categories', ['kind' => 'expense', 'name' => 'Snacks', 'parent_id' => $this->category('Food')->id])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'expense');

        $this->postJson('/api/categories', ['kind' => 'expense', 'name' => 'Snacks', 'parent_id' => $this->category('Food')->id])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['name']]);
    }

    public function test_a_parent_must_be_an_own_top_level_category_of_the_same_kind(): void
    {
        $someoneElses = LedgerAccount::factory()->create();

        foreach ([$this->category('Salary'), $this->category('Groceries'), $this->category('Uncategorized'), $this->category('Bank accounts'), $someoneElses] as $parent) {
            $this->postJson('/api/categories', ['kind' => 'expense', 'name' => 'New', 'parent_id' => $parent->id])
                ->assertUnprocessable()
                ->assertJsonStructure(['errors' => ['parent_id']]);
        }
    }

    public function test_renaming_and_moving(): void
    {
        $travel = $this->category('Travel');

        $this->patchJson("/api/categories/{$travel->id}", ['name' => 'Trips', 'parent_id' => $this->category('Entertainment')->id])->assertOk();
        $this->assertSame('Entertainment', $travel->refresh()->parent->name);

        $food = $this->category('Food');
        $this->patchJson("/api/categories/{$food->id}", ['parent_id' => $this->category('Home')->id])->assertUnprocessable();
        $this->patchJson("/api/categories/{$food->id}", ['parent_id' => $food->id])->assertUnprocessable();
    }

    public function test_archiving_includes_sub_categories_and_restoring_brings_back_the_parent(): void
    {
        $food = $this->category('Food');
        $groceries = $this->category('Groceries');

        $this->postJson("/api/categories/{$food->id}/archive")->assertOk()->assertJsonPath('data.is_archived', true);
        $this->assertTrue($groceries->refresh()->isArchived());

        $this->postJson("/api/categories/{$groceries->id}/restore")->assertOk();
        $this->assertFalse($food->refresh()->isArchived());
        $this->assertTrue($this->category('Eating out')->isArchived());
    }

    public function test_system_categories_can_be_renamed_but_not_removed(): void
    {
        $uncategorized = $this->category('Uncategorized');

        $this->postJson("/api/categories/{$uncategorized->id}/archive")->assertConflict();
        $this->deleteJson("/api/categories/{$uncategorized->id}")->assertConflict();
        $this->patchJson("/api/categories/{$uncategorized->id}", ['name' => 'To sort'])->assertOk();
    }

    public function test_deleting(): void
    {
        $this->deleteJson("/api/categories/{$this->category('Food')->id}")->assertConflict();
        $this->deleteJson("/api/categories/{$this->category('Travel')->id}")->assertNoContent();
    }

    public function test_a_category_with_transactions_can_be_archived_but_not_deleted(): void
    {
        $travel = $this->category('Travel');
        app(LedgerService::class)->move(
            $this->user, '2026-04-01', 'Sample', EntrySource::Import, $travel, $this->category('Cash'), BigDecimal::of('10'),
        );

        $this->deleteJson("/api/categories/{$travel->id}")->assertConflict();
        $this->postJson("/api/categories/{$travel->id}/archive")->assertOk();
    }

    public function test_accounts_that_are_not_categories_or_not_mine_cannot_be_reached(): void
    {
        $someoneElses = LedgerAccount::factory()->create();

        foreach ([$this->category('Bank accounts'), $someoneElses] as $account) {
            $this->patchJson("/api/categories/{$account->id}", ['name' => 'Changed'])->assertNotFound();
            $this->postJson("/api/categories/{$account->id}/archive")->assertNotFound();
            $this->deleteJson("/api/categories/{$account->id}")->assertNotFound();
        }
    }

    public function test_merging_moves_everything_and_keeps_the_books_balanced(): void
    {
        [$travel, $shopping] = [$this->category('Travel'), $this->category('Shopping')];
        $entry = app(LedgerService::class)->move(
            $this->user, '2026-04-01', 'Sample', EntrySource::Import, $travel, $this->category('Cash'), BigDecimal::of('10'),
        );
        $merchant = $this->user->merchants()->create(['name' => 'Sample', 'kind' => 'shop', 'default_ledger_account_id' => $travel->id]);
        $rule = $this->user->categorizationRules()->where('ledger_account_id', $travel->id)->first();

        $this->postJson("/api/categories/{$travel->id}/merge", ['into_id' => $shopping->id])->assertOk()->assertJsonPath('data.name', 'Shopping');

        $this->assertModelMissing($travel);
        $this->assertSame('10.00', $shopping->journalLines()->sole()->debit);
        $this->assertSame((string) $entry->lines()->sum('debit'), (string) $entry->lines()->sum('credit'));
        $this->assertSame([$shopping->id, $shopping->id], [$merchant->refresh()->default_ledger_account_id, $rule->refresh()->ledger_account_id]);
    }

    public function test_merging_is_refused_when_it_would_change_the_meaning(): void
    {
        $travel = $this->category('Travel');
        $this->postJson("/api/categories/{$this->category('Clothes')->id}/archive");

        foreach ([$this->category('Salary'), $this->category('Stocks'), $this->category('Clothes'), $travel, LedgerAccount::factory()->create()] as $into) {
            $this->postJson("/api/categories/{$travel->id}/merge", ['into_id' => $into->id])->assertUnprocessable();
        }

        foreach (['Food', 'Uncategorized'] as $name) {
            $this->postJson("/api/categories/{$this->category($name)->id}/merge", ['into_id' => $travel->id])->assertConflict();
        }
    }
}
