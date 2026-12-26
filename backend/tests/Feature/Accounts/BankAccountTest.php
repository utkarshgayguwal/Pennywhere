<?php

namespace Tests\Feature\Accounts;

use App\Models\Bank;
use App\Models\BankAccount;
use Illuminate\Support\Facades\DB;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class BankAccountTest extends TestCase
{
    use ImportsStatements;

    /** @return array<string, mixed> */
    private function details(): array
    {
        return [
            'bank_id' => Bank::where('parser_key', 'sbi')->sole()->id,
            'nickname' => 'Salary account',
            'account_number' => '00000012345',
            'opening_balance' => '1500.5',
            'opening_date' => '2026-04-01',
        ];
    }

    public function test_adding_an_account_encrypts_the_number_and_adds_a_ledger_account(): void
    {
        $user = $this->registeredUser();

        $response = $this->actingAs($user)->postJson('/api/bank-accounts', $this->details())
            ->assertCreated()
            ->assertJsonPath('data.last_four', '2345')
            ->assertJsonPath('data.opening_balance', '1500.50')
            ->assertJsonPath('data.opening_date', '2026-04-01');

        $this->assertStringNotContainsString('00000012345', $response->getContent());
        $this->assertStringNotContainsString('12345', DB::table('bank_accounts')->value('account_number'));

        $account = BankAccount::sole();
        $this->assertSame('00000012345', $account->account_number);
        $this->assertSame('Salary account', $account->ledgerAccount->name);
        $this->assertSame('1000', $account->ledgerAccount->parent->code);
    }

    public function test_banks_say_whether_their_statements_can_be_read(): void
    {
        Bank::create(['parser_key' => 'other', 'name' => 'Some Other Bank']);

        $banks = collect($this->actingAs($this->registeredUser())->getJson('/api/banks')->assertOk()->json('data'))->pluck('can_import', 'name');

        $this->assertTrue($banks['State Bank of India'] && $banks['IndusInd Bank'] && $banks['Airtel Payments Bank']);
        $this->assertFalse($banks['Some Other Bank']);
    }

    public function test_amounts_must_be_text_with_at_most_two_decimals(): void
    {
        $this->actingAs($this->registeredUser());

        foreach ([1500.5, '1500.555', '1,500', 'abc', '99999999999999'] as $amount) {
            $this->postJson('/api/bank-accounts', [...$this->details(), 'opening_balance' => $amount])
                ->assertUnprocessable()
                ->assertJsonStructure(['errors' => ['opening_balance']]);
        }
    }

    public function test_renaming_keeps_the_number_and_renames_the_ledger_account(): void
    {
        $user = $this->registeredUser();
        $this->actingAs($user)->postJson('/api/bank-accounts', $this->details());
        $account = BankAccount::sole();

        $this->patchJson("/api/bank-accounts/{$account->id}", ['nickname' => 'Main'])
            ->assertOk()
            ->assertJsonPath('data.last_four', '2345');

        $this->assertSame('Main', $account->ledgerAccount()->sole()->name);
    }

    public function test_deleting_removes_the_ledger_account_too(): void
    {
        $user = $this->registeredUser();
        $account = BankAccount::factory()->for($user)->create();

        $this->actingAs($user)->deleteJson("/api/bank-accounts/{$account->id}")->assertNoContent();

        $this->assertModelMissing($account);
        $this->assertDatabaseMissing('ledger_accounts', ['id' => $account->ledger_account_id]);
    }

    public function test_an_account_with_statements_keeps_its_opening_balance_and_cannot_be_deleted(): void
    {
        $account = $this->sbiAccount($this->registeredUser());
        $import = $this->import($account, $this->aprilRows());
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
        $url = "/api/bank-accounts/{$account->id}";

        $this->patchJson($url, ['nickname' => 'Main', 'opening_balance' => '10000', 'opening_date' => '2026-04-01'])
            ->assertOk()
            ->assertJsonPath('data.opening_locked', true);
        $this->patchJson($url, ['opening_balance' => '1'])->assertConflict();
        $this->deleteJson($url)->assertConflict();
    }

    public function test_other_users_accounts_look_like_they_do_not_exist(): void
    {
        $account = BankAccount::factory()->create();
        $this->actingAs($this->registeredUser());

        $this->getJson('/api/bank-accounts')->assertOk()->assertJsonPath('data', []);
        $this->patchJson("/api/bank-accounts/{$account->id}", ['nickname' => 'Mine'])->assertNotFound();
        $this->deleteJson("/api/bank-accounts/{$account->id}")->assertNotFound();
        $this->assertModelExists($account);
    }

    public function test_an_admin_cannot_touch_another_users_account(): void
    {
        $account = BankAccount::factory()->create();
        $admin = $this->registeredUser()->assignRole('admin');

        $this->actingAs($admin)->patchJson("/api/bank-accounts/{$account->id}", ['nickname' => 'Mine'])->assertNotFound();
    }
}
