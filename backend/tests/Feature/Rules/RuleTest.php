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

    public function test_a_new_rule_is_tried_first_and_reaches_the_waiting_preview(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());
        $rows = "/api/imports/{$import->id}/transactions";
        $this->getJson($rows)->assertJsonPath('data.0.category_source', 'none')->assertJsonPath('data.2.category.name', 'Cash');

        foreach (['sample cafe' => 'Mess', 'atm cash 1234' => 'Travel'] as $value => $category) {
            $this->postJson('/api/rules', ['value' => $value, 'category_id' => $this->category($category)->id])
                ->assertCreated()
                ->assertJsonPath('data.is_active', true)
                ->assertJsonPath('data.operator', 'contains');
        }

        $this->getJson('/api/rules')->assertJsonPath('data.0.value', 'atm cash 1234')->assertJsonPath('data.1.value', 'sample cafe');
        $this->getJson($rows)->assertJsonPath('data.0.category.name', 'Mess')->assertJsonPath('data.2.category.name', 'Travel');
    }

    public function test_a_new_rule_never_replaces_what_i_chose_myself(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());
        $row = $import->transactions()->first();
        $this->patchJson("/api/imports/{$import->id}/transactions/{$row->id}", ['category_id' => $this->category('Groceries')->id]);

        $this->postJson('/api/rules', ['value' => 'sample cafe', 'category_id' => $this->category('Mess')->id])->assertCreated();

        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.0.category.name', 'Groceries');
    }

    public function test_a_new_rule_is_checked(): void
    {
        $category = $this->category('Mess')->id;

        foreach ([
            'value' => [['category_id' => $category], ['value' => 'ab', 'category_id' => $category], ['value' => 'Swiggy', 'category_id' => $category]],
            'category_id' => [['value' => 'sample'], ['value' => 'sample', 'category_id' => LedgerAccount::factory()->create()->id]],
            'operator' => [['value' => 'sample', 'category_id' => $category, 'operator' => 'regex']],
        ] as $field => $wrong) {
            foreach ($wrong as $data) {
                $this->postJson('/api/rules', $data)->assertUnprocessable()->assertJsonStructure(['errors' => [$field]]);
            }
        }
    }

    public function test_changing_a_rule_or_turning_it_off(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());
        $rule = $this->rule('atmcash');

        $this->patchJson("/api/rules/{$rule->id}", ['category_id' => $this->category('Travel')->id])->assertOk()->assertJsonPath('data.category.name', 'Travel');
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.2.category.name', 'Travel');

        $this->patchJson("/api/rules/{$rule->id}", ['value' => 'atmcash', 'is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.2.category.name', 'Uncategorized');

        $theirs = $this->rule('swiggy', $this->registeredUser());
        $this->patchJson("/api/rules/{$theirs->id}", ['is_active' => false])->assertNotFound();
    }

    public function test_moving_a_rule_to_the_front(): void
    {
        $first = $this->user->categorizationRules()->orderBy('priority')->first();

        // The rule already in front stays there, and its place in the database changes too.
        foreach ([$this->rule('swiggy'), $this->rule('uber'), $this->rule('uber'), $first] as $rule) {
            $this->postJson("/api/rules/{$rule->id}/move-to-front")->assertOk();
            $this->getJson('/api/rules')->assertJsonPath('data.0.id', $rule->id);
        }

        $theirs = $this->rule('swiggy', $this->registeredUser());
        $this->postJson("/api/rules/{$theirs->id}/move-to-front")->assertNotFound();
    }

    public function test_deleting_a_rule(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());

        $this->deleteJson("/api/rules/{$this->rule('atmcash')->id}")->assertNoContent();
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.2.category_source', 'none');

        $theirs = $this->rule('swiggy', $this->registeredUser());
        $this->deleteJson("/api/rules/{$theirs->id}")->assertNotFound();
        $this->assertModelExists($theirs);
    }

    public function test_previewing_what_a_keyword_matches(): void
    {
        $this->import($this->sbiAccount($this->registeredUser()), $this->aprilRows());
        $this->import($this->sbiAccount($this->user), $this->aprilRows());

        $this->postJson('/api/rules/preview', ['value' => 'ATM cash', 'operator' => 'contains'])
            ->assertOk()
            ->assertExactJsonStructure(['success', 'message', 'data' => ['count', 'examples'], 'errors'])
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.examples.0', 'ATM CASH 1234');
        $this->postJson('/api/rules/preview', ['value' => 'ash 1', 'operator' => 'starts_word'])->assertJsonPath('data.count', 0);
        $this->postJson('/api/rules/preview', ['value' => 'a', 'operator' => 'contains'])->assertUnprocessable();
    }
}
