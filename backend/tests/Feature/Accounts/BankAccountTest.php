<?php

namespace Tests\Feature\Accounts;

use App\Models\Bank;
use App\Models\BankAccount;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BankAccountTest extends TestCase
{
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

    public function test_amounts_must_be_text_with_at_most_two_decimals(): void
    {
        $this->actingAs($this->registeredUser());

        foreach ([1500.5, '1500.555', '1,500', 'abc', '99999999999999'] as $amount) {
            $this->postJson('/api/bank-accounts', [...$this->details(), 'opening_balance' => $amount])
                ->assertUnprocessable()
                ->assertJsonStructure(['errors' => ['opening_balance']]);
        }
    }
}
