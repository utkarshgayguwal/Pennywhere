<?php

namespace Tests\Feature\Transactions;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\User;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class ChangeCategoryTest extends TestCase
{
    use ImportsStatements;

    private const string STORE = 'WDL TFR UPI/DR/40000000001%d/SAMPLE STORE/YESB/paytmqr1@ok/UPI';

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

    /** @param list<array{string, string, string, ?string, ?string, string}> $rows */
    private function confirmed(BankAccount $account, array $rows): void
    {
        $this->postJson("/api/imports/{$this->import($account, $rows)->id}/confirm")->assertOk();
    }

    private function row(string $text): BankTransaction
    {
        return BankTransaction::where('user_id', $this->user->id)->where('narration', 'like', "%{$text}%")->firstOrFail();
    }

    public function test_the_ledger_changes_and_still_balances(): void
    {
        $this->confirmed($this->account, $this->aprilRows());
        $row = $this->row('SAMPLE CAFE');

        $this->patchJson("/api/transactions/{$row->id}", ['category_id' => $this->category('Mess')->id])
            ->assertOk()
            ->assertJsonPath('data.category.name', 'Mess');

        $this->assertSame('250.00', $this->category('Mess')->journalLines()->sole()->debit);
        $this->assertFalse($this->category('Uncategorized')->journalLines()->exists());
        $entry = JournalEntry::with('lines')->findOrFail($row->journal_entry_id);
        $this->assertSame((string) $entry->lines->sum('debit'), (string) $entry->lines->sum('credit'));
    }

    public function test_a_shop_is_remembered_but_its_other_transactions_stay(): void
    {
        $this->confirmed($this->account, [
            ['01/04/2026', '01/04/2026', sprintf(self::STORE, 1), '100.00', null, '900.00'],
            ['02/04/2026', '02/04/2026', sprintf(self::STORE, 2), '100.00', null, '800.00'],
        ]);

        $this->patchJson("/api/transactions/{$this->row('400000000011')->id}", ['category_id' => $this->category('Groceries')->id])
            ->assertJsonPath('data.merchant.remembered_category_id', $this->category('Groceries')->id);

        $this->assertSame(1, $this->category('Groceries')->journalLines()->count());
    }

    public function test_a_refund_follows_the_payment_it_cancels(): void
    {
        $this->confirmed($this->account, [
            ...$this->aprilRows(),
            ['05/04/2026', '05/04/2026', 'DEP TFR UPI/CR/400000000001/SAMPLE CAFE/YESB/samplecafe@ok/UPI', null, '250.00', '56,000.00'],
        ]);

        $this->patchJson("/api/transactions/{$this->row('UPI/DR/400000000001')->id}", ['category_id' => $this->category('Mess')->id])->assertOk();

        $lines = $this->category('Mess')->journalLines()->get();
        $this->assertSame(['250.00', '250.00'], [(string) $lines->sum('debit').'.00', (string) $lines->sum('credit').'.00']);
    }

    public function test_a_transfer_between_my_accounts_has_no_category(): void
    {
        $this->confirmed($this->account, [['01/04/2026', '01/04/2026', 'WDL TFR UPI/DR/400000000009/ME/SBIN/me@ok/UPI', '10.00', null, '90.00']]);
        $this->confirmed($this->sbiAccount($this->user), [['01/04/2026', '01/04/2026', 'DEP TFR UPI/CR/400000000009/ME/SBIN/me@ok/UPI', null, '10.00', '20.00']]);

        $this->getJson('/api/transactions')->assertJsonPath('data.0.is_transfer', true)->assertJsonPath('data.1.is_transfer', true);
        $this->patchJson("/api/transactions/{$this->row('UPI/DR')->id}", ['category_id' => $this->category('Mess')->id])->assertConflict();
    }

    public function test_only_my_own_rows_in_the_ledger_and_my_own_categories(): void
    {
        $import = $this->import($this->account, $this->aprilRows());
        $row = $this->row('SAMPLE CAFE');
        $mess = $this->category('Mess')->id;

        $this->patchJson("/api/transactions/{$row->id}", ['category_id' => $mess])->assertNotFound();
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        foreach ([$this->account->ledger_account_id, LedgerAccount::factory()->create()->id] as $wrong) {
            $this->patchJson("/api/transactions/{$row->id}", ['category_id' => $wrong])->assertUnprocessable();
        }

        $this->actingAs($this->registeredUser())->patchJson("/api/transactions/{$row->id}", ['category_id' => $mess])->assertNotFound();
    }

    public function test_changing_many_at_once_is_all_or_nothing(): void
    {
        $this->confirmed($this->account, $this->aprilRows());
        $ids = BankTransaction::where('narration', 'ATM CASH 1234')->pluck('id')->all();
        $travel = $this->category('Travel');

        $this->patchJson('/api/transactions', ['ids' => $ids, 'category_id' => $travel->id])->assertOk()->assertJsonPath('data.updated', 2);
        $this->assertSame(2, $travel->journalLines()->count());

        $this->confirmed($this->sbiAccount($this->registeredUser()), $this->aprilRows());
        $theirs = BankTransaction::latest('id')->value('id');
        $this->actingAs($this->user)
            ->patchJson('/api/transactions', ['ids' => [...$ids, $theirs], 'category_id' => $this->category('Mess')->id])
            ->assertNotFound();
        $this->assertSame(2, $travel->journalLines()->count());

        $this->patchJson('/api/transactions', ['ids' => [], 'category_id' => $travel->id])->assertUnprocessable();
    }
}
