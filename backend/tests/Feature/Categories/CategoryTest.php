<?php

namespace Tests\Feature\Categories;

use App\Models\LedgerAccount;
use App\Models\User;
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
}
