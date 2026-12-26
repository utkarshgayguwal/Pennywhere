<?php

namespace Tests\Feature\Categories;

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

    public function test_the_list_holds_categories_and_investments_but_no_other_accounts(): void
    {
        $names = collect($this->getJson('/api/categories')->assertOk()->json('data'))->pluck('kind', 'name');

        $this->assertSame('expense', $names['Groceries']);
        $this->assertSame('income', $names['Salary']);
        $this->assertSame('investment', $names['Mutual funds']);
        $this->assertFalse($names->has('Bank accounts'));
        $this->assertFalse($names->has('Opening balances'));
    }
}
