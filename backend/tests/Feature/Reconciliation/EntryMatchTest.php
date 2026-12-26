<?php

namespace Tests\Feature\Reconciliation;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Ledger\GeneralLedger;
use App\Services\Reconciliation\BankBalanceCheck;
use App\Services\Reports\Period;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class EntryMatchTest extends TestCase
{
    use ImportsStatements;

    private const array PETROL = ['12/04/2026', '12/04/2026', 'WDL TFR POS*ABCD0001234*PUMP', '500.00', null, '1,500.00'];

    private User $user;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->bank = $this->sbiAccount($this->user);
        $this->actingAs($this->user);
    }

    /** @param array<string, mixed> $changes */
    private function add(array $changes = []): int
    {
        return $this->postJson('/api/entries', [
            'direction' => 'out', 'amount' => '500', 'date' => '2026-04-10', 'description' => 'Petrol for the trip',
            'account_id' => $this->bank->ledger_account_id, 'category_id' => $this->user->ledgerAccounts()->where('name', 'Fuel')->sole()->id, ...$changes,
        ])->assertCreated()->json('data.id');
    }

    private function statement(array ...$rows): int
    {
        $import = $this->import($this->bank, $rows);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        return $import->id;
    }

    private function row(string $text = 'PUMP'): BankTransaction
    {
        return $this->bank->transactions()->where('narration', 'like', "%{$text}%")->sole();
    }

    /** @return list<int> the bank rows suggested for an entry */
    private function suggested(int $entry): array
    {
        $item = collect($this->getJson('/api/transactions?by_hand=1')->json('data'))->firstWhere(fn (array $item) => $item['by_hand'] && $item['id'] === $entry);

        return array_column($item['look_alikes'], 'id');
    }

    private function assertBooks(string $spent, string $difference): void
    {
        $this->getJson('/api/dashboard/widgets/spent?from=2026-04-01&to=2026-04-30')->assertJsonPath('data.amount', $spent);
        $this->assertSame($difference, app(BankBalanceCheck::class)->at($this->user, Period::month('2026-04')->to)[0]['difference']);
        $balances = app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31');
        $this->assertSame($balances['total_debit'], $balances['total_credit']);
    }

    public function test_an_entry_and_its_bank_row_become_one_payment(): void
    {
        $entry = $this->add();
        $import = $this->statement(['01/04/2026', '01/04/2026', 'ATM CASH 1', '100.00', null, '2,000.00'], self::PETROL);
        $this->getJson("/api/imports/{$import}")->assertJsonPath('data.look_alikes', 1);
        $this->assertSame([$this->row()->id], $this->suggested($entry));
        $this->assertBooks('1000.00', '-500.00');

        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $this->row()->id])->assertOk();

        $this->assertBooks('500.00', '0.00');
        $this->getJson("/api/imports/{$import}")->assertJsonPath('data.look_alikes', 0);
        $this->getJson('/api/transactions?search=trip')->assertJsonCount(1, 'data')->assertJson(['data' => [[
            'id' => $this->row()->id, 'by_hand' => false, 'date' => '2026-04-12', 'category' => ['name' => 'Fuel'],
            'entry' => ['id' => $entry, 'description' => 'Petrol for the trip'],
        ]]]);
        $this->assertSame('2026-04-12', JournalEntry::findOrFail($entry)->entry_date->toDateString());

        // It follows the bank now.
        $this->deleteJson("/api/entries/{$entry}")->assertConflict();
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $this->row()->id])->assertConflict();
    }

    public function test_it_can_be_taken_back(): void
    {
        $entry = $this->add();
        $this->statement(self::PETROL);
        $this->deleteJson("/api/entries/{$entry}/match")->assertConflict();
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $this->row()->id])->assertOk();

        $this->deleteJson("/api/entries/{$entry}/match")->assertOk();

        $this->assertBooks('1000.00', '-500.00');
        $this->assertSame('Fuel', $this->row()->load('bankAccount', 'journalEntry.lines.ledgerAccount')->currentCategory()->name);
        $this->deleteJson("/api/entries/{$entry}")->assertNoContent();
        $this->assertBooks('500.00', '0.00');
    }

    public function test_only_a_row_that_fits_is_suggested(): void
    {
        $entry = $this->add();
        $this->statement(
            ['02/04/2026', '02/04/2026', 'WDL TFR POS*ABCD0001234*TOO EARLY', '500.00', null, '2,000.00'],
            ['09/04/2026', '09/04/2026', 'WDL TFR POS*ABCD0001234*NEAREST', '500.00', null, '1,500.00'],
            ['10/04/2026', '10/04/2026', 'DEP TFR NEFT*ABCD0001234*WRONG WAY', null, '500.00', '2,000.00'],
            ['10/04/2026', '10/04/2026', 'WDL TFR POS*ABCD0001234*OTHER SUM', '500.01', null, '1,499.99'],
            ['17/04/2026', '17/04/2026', 'WDL TFR POS*ABCD0001234*LAST', '500.00', null, '999.99'],
        );

        $this->assertSame([$this->row('NEAREST')->id, $this->row('LAST')->id], $this->suggested($entry));
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $this->row('OTHER SUM')->id])->assertConflict();
    }

    public function test_an_entry_from_cash_can_turn_out_to_be_a_bank_payment(): void
    {
        $cash = $this->user->ledgerAccounts()->where('name', 'Cash')->sole()->id;
        $entry = $this->add(['account_id' => $cash, 'date' => '2026-04-11']);
        $tooFar = $this->add(['account_id' => $cash, 'date' => '2026-04-10']);
        $import = $this->statement(['11/04/2026', '11/04/2026', 'ATM CASH 1', '500.00', null, '2,000.00'], self::PETROL);

        // The cash taken from the machine that day is another thing than what it was spent on.
        $this->assertSame([$this->row()->id], $this->suggested($entry));
        $this->assertSame([], $this->suggested($tooFar));
        $this->getJson("/api/imports/{$import}")->assertJsonPath('data.look_alikes', 1);

        $this->deleteJson("/api/entries/{$tooFar}")->assertNoContent();
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $this->row()->id])->assertOk();

        $this->assertBooks('500.00', '0.00');
        // Only the withdrawal is left in cash.
        $this->assertSame('500.00', (string) collect(app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31')['accounts'])->firstWhere('id', $cash)['debit']);
        $this->deleteJson("/api/entries/{$entry}/match")->assertOk();
        $this->assertBooks('1000.00', '-500.00');
    }

    public function test_rows_of_another_user_are_never_suggested(): void
    {
        $other = $this->registeredUser();
        $theirs = $this->import($this->sbiAccount($other), [self::PETROL]);
        $this->postJson("/api/imports/{$theirs->id}/confirm")->assertOk();
        $row = $theirs->transactions()->sole()->id;

        $this->actingAs($this->user);
        $entry = $this->add(['date' => '2026-04-12']);
        $this->assertSame([], $this->suggested($entry));
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $row])->assertConflict();
    }

    public function test_the_month_check_names_an_entry_the_bank_does_not_show(): void
    {
        $this->add();
        $this->statement(['30/04/2026', '30/04/2026', 'ATM CASH 1', '100.00', null, '1,000.00']);
        // The statement starts later, so the opening balance already holds the payment.
        $this->assertBooks('500.00', '0.00');

        $this->statement(['01/04/2026', '01/04/2026', 'ATM CASH 2', '100.00', null, '1,100.00']);
        $check = $this->getJson('/api/months/2026-04')->json('data.accounts.0');
        $this->assertSame('-500.00', $check['difference']);
        $this->assertSame([['date' => '2026-04-10', 'description' => 'Petrol for the trip', 'amount' => '-500.00', 'by_hand' => true]], $check['only_in_records']);
    }

    public function test_a_closed_month_and_someone_elses_entry_are_refused(): void
    {
        $entry = $this->add(['date' => '2026-05-02']);
        $this->statement(['28/04/2026', '28/04/2026', 'WDL TFR POS*ABCD0001234*PUMP', '500.00', null, '1,500.00']);
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $match = ['transaction_id' => $this->row()->id];

        $this->postJson("/api/entries/{$entry}/match", $match)->assertConflict();
        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Petrol'])->assertOk();
        $this->postJson("/api/entries/{$entry}/match", $match)->assertOk();
        $this->getJson('/api/months/2026-04')->assertJsonPath('data.history.0.action', 'entry_matched');

        $this->actingAs($this->registeredUser());
        $this->postJson("/api/entries/{$entry}/match", $match)->assertNotFound();
        $this->deleteJson("/api/entries/{$entry}/match")->assertNotFound();
    }

    public function test_a_matched_payment_can_still_turn_out_to_be_a_transfer(): void
    {
        $other = $this->sbiAccount($this->user);
        $entry = $this->add();
        $this->statement(self::PETROL);
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $this->row()->id])->assertOk();

        $url = "/api/transactions/{$this->row()->id}/transfer";
        $this->postJson($url, ['bank_account_id' => $other->id])->assertOk()->assertJsonPath('data.entry', null);
        $this->assertBooks('0.00', '0.00');
        $this->deleteJson("/api/entries/{$entry}/match")->assertNotFound();
        $this->deleteJson($url)->assertOk();
        $this->assertBooks('500.00', '0.00');
    }
}
