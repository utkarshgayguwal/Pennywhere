<?php

namespace Tests\Feature\Imports;

use App\Enums\ImportStatus;
use App\Models\LedgerAccount;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class PreviewImportTest extends TestCase
{
    use ImportsStatements;

    public function test_the_list_holds_only_my_imports(): void
    {
        $this->import($this->sbiAccount($this->registeredUser()), $this->aprilRows());
        $user = $this->registeredUser();
        $mine = $this->import($this->sbiAccount($user), $this->aprilRows());

        $this->actingAs($user)->getJson('/api/imports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_showing_one_import(): void
    {
        $import = $this->import($this->sbiAccount($this->registeredUser()), $this->aprilRows());

        $this->getJson("/api/imports/{$import->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'ready')
            ->assertJsonPath('data.opening_balance', '10000.00')
            ->assertJsonPath('data.sets_opening_balance', true)
            ->assertJsonPath('data.gap', null);

        $this->actingAs($this->registeredUser())->getJson("/api/imports/{$import->id}")->assertNotFound();
    }

    public function test_a_statement_missing_in_between_is_pointed_out(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $this->import($account, $this->aprilRows())->update(['status' => ImportStatus::Confirmed]);
        $june = $this->import($account, [['01/06/2026', '01/06/2026', 'CHARGES', '10.00', null, '20,000.00']]);

        $this->getJson("/api/imports/{$june->id}")
            ->assertJsonPath('data.gap.previous_closing_balance', '55750.00')
            ->assertJsonPath('data.sets_opening_balance', false);
    }

    public function test_listing_the_rows_of_an_import(): void
    {
        $import = $this->import($this->sbiAccount($this->registeredUser()), $this->aprilRows());

        $this->getJson("/api/imports/{$import->id}/transactions")
            ->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.amount', '250.00')
            ->assertJsonPath('data.0.direction', 'out')
            ->assertJsonPath('data.0.category.name', 'Uncategorized')
            ->assertJsonPath('data.1.category.name', 'Uncategorized income');

        $this->actingAs($this->registeredUser())->getJson("/api/imports/{$import->id}/transactions")->assertNotFound();
    }

    public function test_choosing_a_category_for_a_row(): void
    {
        $user = $this->registeredUser();
        $import = $this->import($this->sbiAccount($user), $this->aprilRows());
        $url = "/api/imports/{$import->id}/transactions/{$import->transactions()->first()->id}";
        $id = fn (string $name) => $user->ledgerAccounts()->where('name', $name)->sole()->id;

        $this->patchJson($url, ['category_id' => $id('Mess')])
            ->assertOk()
            ->assertJsonPath('data.category.name', 'Mess')
            ->assertJsonPath('data.category_source', 'user');

        foreach ([$id('Bank accounts'), $id('Opening balances'), LedgerAccount::factory()->create()->id] as $wrong) {
            $this->patchJson($url, ['category_id' => $wrong])->assertUnprocessable();
        }

        $import->update(['status' => ImportStatus::Confirmed]);
        $this->patchJson($url, ['category_id' => $id('Mess')])->assertConflict();
    }

    public function test_a_row_is_only_reached_through_its_own_import(): void
    {
        $user = $this->registeredUser();
        $theirs = $this->import($this->sbiAccount($this->registeredUser()), $this->aprilRows());
        $mine = $this->import($this->sbiAccount($user), $this->aprilRows());
        $category = $user->ledgerAccounts()->where('name', 'Mess')->sole()->id;

        $this->patchJson("/api/imports/{$mine->id}/transactions/{$theirs->transactions()->first()->id}", ['category_id' => $category])
            ->assertNotFound();
    }

    public function test_discarding_removes_the_rows_but_never_a_confirmed_import(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $import = $this->import($account, $this->aprilRows());

        $this->deleteJson("/api/imports/{$import->id}")->assertNoContent();
        $this->assertDatabaseEmpty('bank_transactions');

        $confirmed = $this->import($account, $this->aprilRows());
        $this->postJson("/api/imports/{$confirmed->id}/confirm")->assertOk();
        $this->deleteJson("/api/imports/{$confirmed->id}")->assertConflict();
        $this->assertDatabaseCount('bank_transactions', 4);
    }
}
