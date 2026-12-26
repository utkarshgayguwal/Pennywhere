<?php

namespace Tests\Feature\Ledger;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\JournalLine;
use App\Models\User;
use Tests\TestCase;

class OpeningBalanceTest extends TestCase
{
    private function addAccount(User $user, string $balance, ?string $date = '2026-04-01'): BankAccount
    {
        $this->actingAs($user)->postJson('/api/bank-accounts', [
            'bank_id' => Bank::firstOrFail()->id, 'nickname' => 'Main', 'opening_balance' => $balance, 'opening_date' => $date,
        ])->assertCreated();

        return BankAccount::latest('id')->firstOrFail();
    }

    public function test_it_is_posted_against_opening_balances(): void
    {
        $user = $this->registeredUser();
        $account = $this->addAccount($user, '1500.50');

        $this->assertSame('1500.50', JournalLine::where('ledger_account_id', $account->ledger_account_id)->sole()->debit);
        $other = JournalLine::where('ledger_account_id', '!=', $account->ledger_account_id)->with('ledgerAccount')->sole();
        $this->assertSame('1500.50', $other->credit);
        $this->assertSame('3000', $other->ledgerAccount->code);
    }

    public function test_changing_it_replaces_the_entry(): void
    {
        $user = $this->registeredUser();
        $account = $this->addAccount($user, '1500.50');

        $this->patchJson("/api/bank-accounts/{$account->id}", ['opening_balance' => '-200'])->assertOk();

        $this->assertSame(1, $user->journalEntries()->count());
        $this->assertSame('200.00', JournalLine::where('ledger_account_id', $account->ledger_account_id)->sole()->credit);
    }

    public function test_nothing_is_posted_for_zero_or_without_a_date(): void
    {
        $user = $this->registeredUser();
        $this->addAccount($user, '0');
        $this->addAccount($user, '100', null);

        $this->assertDatabaseEmpty('journal_entries');
    }

    public function test_deleting_the_account_removes_the_entry(): void
    {
        $user = $this->registeredUser();
        $account = $this->addAccount($user, '100');

        $this->deleteJson("/api/bank-accounts/{$account->id}")->assertNoContent();
        $this->assertDatabaseEmpty('journal_entries');
    }
}
