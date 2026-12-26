<?php

namespace Tests\Feature\Imports;

use App\Enums\ImportStatus;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\StatementImport;
use App\Models\User;
use Brick\Math\BigDecimal;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class ConfirmImportTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
    }

    private function confirm(StatementImport $import): StatementImport
    {
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk()->assertJsonPath('data.status', 'confirmed');

        return $import->refresh();
    }

    /** What the ledger says an account holds: debits minus credits. */
    private function balance(string|BankAccount $account): string
    {
        $id = $account instanceof BankAccount
            ? $account->ledger_account_id
            : $this->user->ledgerAccounts()->where('name', $account)->sole()->id;
        $lines = JournalLine::where('ledger_account_id', $id);

        return (string) BigDecimal::of($lines->sum('debit'))->minus(BigDecimal::of($lines->sum('credit')))->toScale(2);
    }

    private function choose(StatementImport $import, int $row, string $category): void
    {
        $id = $import->transactions()->orderBy('id')->skip($row)->firstOrFail()->id;
        $this->patchJson("/api/imports/{$import->id}/transactions/{$id}", [
            'category_id' => $this->user->ledgerAccounts()->where('name', $category)->sole()->id,
        ])->assertOk();
    }

    public function test_the_ledger_agrees_with_the_bank_after_confirming(): void
    {
        $account = $this->sbiAccount($this->user);
        $import = $this->import($account, $this->aprilRows());
        $this->choose($import, 0, 'Mess');
        $this->choose($import, 2, 'Cash');

        $this->confirm($import);

        $this->assertSame('55750.00', $this->balance($account));
        $this->assertSame('250.00', $this->balance('Mess'));
        $this->assertSame('2000.00', $this->balance('Cash'));
        $this->assertSame('2000.00', $this->balance('Uncategorized'));
        $this->assertSame('-50000.00', $this->balance('Uncategorized income'));
        $this->assertSame('-10000.00', $this->balance('Opening balances'));

        foreach (JournalEntry::with('lines')->get() as $entry) {
            $this->assertSame((string) $entry->lines->sum('debit'), (string) $entry->lines->sum('credit'));
        }

        $this->assertSame(0, BankTransaction::whereNull('journal_entry_id')->count());
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.0.category.name', 'Mess');
    }

    public function test_it_can_only_be_confirmed_once(): void
    {
        $import = $this->confirm($this->import($this->sbiAccount($this->user), $this->aprilRows()));

        $this->postJson("/api/imports/{$import->id}/confirm")->assertConflict();
        $this->assertSame(5, JournalEntry::count());
    }

    public function test_a_statement_with_a_missing_row_is_refused(): void
    {
        $rows = $this->aprilRows();
        unset($rows[1]);
        $import = $this->import($this->sbiAccount($this->user), array_values($rows));

        $this->assertSame(ImportStatus::Ready, $import->status);
        $this->getJson("/api/imports/{$import->id}")->assertJsonCount(1, 'data.balance_breaks');
        $this->postJson("/api/imports/{$import->id}/confirm")->assertConflict();
        $this->assertDatabaseEmpty('journal_entries');
    }

    public function test_an_earlier_statement_moves_the_opening_balance_back(): void
    {
        $account = $this->sbiAccount($this->user);
        $this->confirm($this->import($account, $this->aprilRows()));
        $march = $this->import($account, [['15/03/2026', '15/03/2026', 'CHARGES', '500.00', null, '10,000.00']]);

        $this->getJson("/api/imports/{$march->id}")->assertJsonPath('data.sets_opening_balance', true);
        $this->confirm($march);

        $account->refresh();
        $this->assertSame(['10500.00', '2026-03-15'], [$account->opening_balance, $account->opening_date->toDateString()]);
        $this->assertSame('55750.00', $this->balance($account));
    }

    public function test_a_refund_cancels_the_spending_instead_of_counting_as_income(): void
    {
        $refund = 'DEP TFR UPI/CR/400000000001/SAMPLE CAFE/YESB/samplecafe@ok/UPI';
        $import = $this->import($this->sbiAccount($this->user), [
            ...$this->aprilRows(),
            ['05/04/2026', '05/04/2026', $refund, null, '250.00', '56,000.00'],
        ]);
        $this->choose($import, 0, 'Mess');

        $this->confirm($import);

        $this->assertSame('0.00', $this->balance('Mess'));
        $this->assertSame('-50000.00', $this->balance('Uncategorized income'));
    }

    public function test_a_transfer_between_my_accounts_is_one_entry_and_not_spending(): void
    {
        [$first, $second] = [$this->sbiAccount($this->user), $this->sbiAccount($this->user)];
        $this->confirm($this->import($first, [
            ['01/04/2026', '01/04/2026', 'WDL TFR UPI/DR/400000000009/MYSELF/SBIN/me@ok/UPI', '1,000.00', null, '4,000.00'],
        ]));
        $this->assertSame('1000.00', $this->balance('Uncategorized'));

        $import = $this->import($second, [
            ['01/04/2026', '01/04/2026', 'DEP TFR UPI/CR/400000000009/MYSELF/SBIN/me2@ok/UPI', null, '1,000.00', '1,500.00'],
        ]);
        $this->getJson("/api/imports/{$import->id}/transactions")
            ->assertJsonPath('data.0.category_source', 'transfer')
            ->assertJsonPath('data.0.category.id', $first->ledger_account_id);
        $this->confirm($import);

        $this->assertSame('0.00', $this->balance('Uncategorized'));
        $this->assertSame('0.00', $this->balance('Uncategorized income'));
        $this->assertSame(['4000.00', '1500.00'], [$this->balance($first), $this->balance($second)]);
        $this->assertSame(1, BankTransaction::distinct()->count('journal_entry_id'));
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.0.category.id', $first->ledger_account_id);
    }

    public function test_the_same_upi_number_of_another_user_is_never_paired(): void
    {
        $row = fn (string $kind, ?string $out, ?string $in) => [['01/04/2026', '01/04/2026', "TFR UPI/{$kind}/400000000009/X/SBIN/x@ok/UPI", $out, $in, '5,000.00']];
        $this->confirm($this->import($this->sbiAccount($this->user), $row('DR', '100.00', null)));

        $other = $this->registeredUser();
        $this->confirm($this->import($this->sbiAccount($other), $row('CR', null, '100.00')));

        $this->assertSame('100.00', $this->balance('Uncategorized'));
        $this->assertSame(2, $other->journalEntries()->count());
    }

    public function test_only_the_owner_can_confirm(): void
    {
        $import = $this->import($this->sbiAccount($this->user), $this->aprilRows());

        $this->actingAs($this->registeredUser())->postJson("/api/imports/{$import->id}/confirm")->assertNotFound();
    }
}
