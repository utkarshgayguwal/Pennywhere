<?php

namespace Tests\Feature\Rules;

use App\Models\CategorizationRule;
use App\Models\LedgerAccount;
use App\Models\User;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class RuleTest extends TestCase
{
    use ImportsStatements;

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

    private function rule(string $value, ?User $user = null): CategorizationRule
    {
        return ($user ?? $this->user)->categorizationRules()->where('value', $value)->sole();
    }

    public function test_listing_my_rules_in_the_order_they_are_tried(): void
    {
        $this->registeredUser();

        $values = $this->getJson('/api/rules')->assertOk()->assertJsonPath('data.0.category.name', 'Groceries')->json('data.*.value');

        $this->assertCount($this->user->categorizationRules()->count(), $values);
        $this->assertLessThan(array_search('swiggy', $values, true), array_search('instamart', $values, true));
    }
}
