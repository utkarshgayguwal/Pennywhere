<?php

namespace Tests\Feature\Transactions;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\User;
use App\Services\Ledger\GeneralLedger;
use App\Services\Reconciliation\BankBalanceCheck;
use App\Services\Reports\Period;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use ImportsStatements;

    /** Sent by NEFT, so nothing but the amount and the day says that they are one payment. */
    private const array SENT = ['10/04/2026', '10/04/2026', 'WDL TFR NEFT*ABCD0001234*N1*ME', '500.00', null, '1,500.00'];

    private const array RECEIVED = ['12/04/2026', '12/04/2026', 'DEP TFR NEFT*WXYZ0001234*N1*ME', null, '500.00', '800.00'];

    private User $user;

    private BankAccount $from;

    private BankAccount $to;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->from = $this->sbiAccount($this->user);
        $this->to = $this->sbiAccount($this->user);
    }

    private function confirmed(BankAccount $account, array ...$rows): void
    {
        $this->postJson("/api/imports/{$this->import($account, $rows)->id}/confirm")->assertOk();
    }

    private function row(BankAccount $account, string $text = 'NEFT'): BankTransaction
    {
        return $account->transactions()->where('narration', 'like', "%{$text}%")->sole();
    }

    private function mark(BankTransaction $row, BankAccount $other): TestResponse
    {
        return $this->postJson("/api/transactions/{$row->id}/transfer", ['bank_account_id' => $other->id]);
    }

    private function assertBooks(string $spent, string $earned, string $month = '2026-04'): void
    {
        foreach (['spent' => $spent, 'earned' => $earned] as $widget => $amount) {
            [$from, $to] = Period::month($month)->dates();
            $this->getJson("/api/dashboard/widgets/{$widget}?from={$from}&to={$to}")->assertOk()->assertJsonPath('data.amount', $amount);
        }

        $balances = app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31');
        $this->assertSame($balances['total_debit'], $balances['total_credit']);
    }

    /** @return list<?string> the difference of each account that had started */
    private function differences(string $month = '2026-04'): array
    {
        return array_column(app(BankBalanceCheck::class)->at($this->user, Period::month($month)->to), 'difference');
    }

    public function test_it_finds_the_row_of_the_other_bank(): void
    {
        $this->confirmed($this->from, self::SENT);
        $this->confirmed($this->to, self::RECEIVED);
        $this->assertBooks('500.00', '500.00');

        $this->mark($this->row($this->from), $this->to)->assertOk()
            ->assertJsonPath('data.is_transfer', true)
            ->assertJsonPath('data.is_matched', true)
            ->assertJsonPath('data.category.name', $this->to->ledgerAccount->name);

        $this->assertSame($this->row($this->from)->journal_entry_id, $this->row($this->to)->journal_entry_id);
        $this->assertBooks('0.00', '0.00');
        $this->assertSame(['0.00', '0.00'], $this->differences());
        $this->mark($this->row($this->to), $this->from)->assertConflict();
    }

    public function test_the_list_can_show_only_transfers(): void
    {
        $this->confirmed($this->from, ['09/04/2026', '09/04/2026', 'ATM CASH 1', '100.00', null, '2,000.00'], self::SENT);
        $this->mark($this->row($this->from), $this->to)->assertOk();

        $this->getJson('/api/transactions?transfers=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.is_transfer', true);
        $this->getJson('/api/transactions')->assertJsonCount(2, 'data');
    }

    public function test_it_works_from_the_receiving_side_too(): void
    {
        $this->confirmed($this->from, self::SENT);
        $this->confirmed($this->to, self::RECEIVED);

        $this->mark($this->row($this->to), $this->from)->assertOk()->assertJsonPath('data.is_matched', true);
        $this->assertBooks('0.00', '0.00');
        $this->assertSame(['0.00', '0.00'], $this->differences());
    }

    public function test_a_statement_that_comes_later_joins_the_transfer(): void
    {
        $this->confirmed($this->from, self::SENT);
        $this->mark($this->row($this->from), $this->to)->assertOk()->assertJsonPath('data.is_matched', false);
        $this->assertBooks('0.00', '0.00');

        $import = $this->import($this->to, [self::RECEIVED]);
        $this->getJson("/api/imports/{$import->id}/transactions")->assertJsonPath('data.0.category_source', 'transfer');
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $this->assertSame($this->row($this->from)->journal_entry_id, $this->row($this->to)->journal_entry_id);
        $this->assertBooks('0.00', '0.00');
        $this->assertSame(['0.00', '0.00'], $this->differences());
    }

    public function test_a_upi_transfer_marked_by_hand_is_not_counted_twice(): void
    {
        $this->confirmed($this->from, ['10/04/2026', '10/04/2026', 'WDL TFR UPI/DR/400000000009/ME/SBIN/me@ok/UPI', '500.00', null, '1,500.00']);
        $this->mark($this->row($this->from, 'UPI'), $this->to)->assertOk();
        $this->confirmed($this->to, ['10/04/2026', '10/04/2026', 'DEP TFR UPI/CR/400000000009/ME/SBIN/me@ok/UPI', null, '500.00', '800.00']);

        $this->assertSame($this->row($this->from, 'UPI')->journal_entry_id, $this->row($this->to, 'UPI')->journal_entry_id);
        $this->assertSame(['0.00', '0.00'], $this->differences());
    }

    public function test_money_sent_before_the_other_account_starts_is_part_of_its_opening_balance(): void
    {
        $this->confirmed($this->from, self::SENT);
        $this->confirmed($this->to, ['05/05/2026', '05/05/2026', 'ATM CASH 1', '100.00', null, '700.00']);

        $this->mark($this->row($this->from), $this->to)->assertOk();
        $this->assertSame(['0.00', '0.00'], $this->differences('2026-05'));
        $this->assertBooks('0.00', '0.00');

        // The statement in between brings the row itself, and the opening balance moves to its start.
        $this->confirmed($this->to, self::RECEIVED);
        $this->assertSame(['0.00', '0.00'], $this->differences());
        $this->assertSame(['0.00', '0.00'], $this->differences('2026-05'));

        $this->deleteJson("/api/transactions/{$this->row($this->from)->id}/transfer")->assertOk();
        $this->assertSame(['0.00', '0.00'], $this->differences('2026-05'));
    }

    public function test_a_transfer_the_other_bank_does_not_show_is_named_in_the_month_check(): void
    {
        $this->confirmed($this->from, self::SENT);
        $this->confirmed($this->to, ['01/04/2026', '01/04/2026', 'ATM CASH 1', '100.00', null, '700.00'], ['25/04/2026', '25/04/2026', 'ATM CASH 2', '100.00', null, '600.00']);
        $this->mark($this->row($this->from), $this->to)->assertOk()->assertJsonPath('data.is_matched', false);

        $check = collect($this->getJson('/api/months/2026-04')->json('data.accounts'))->firstWhere('id', $this->to->id);
        $this->assertSame(['500.00', []], [$check['difference'], $check['gaps']]);
        $this->assertSame(['2026-04-10', '500.00'], [$check['only_in_records'][0]['date'], $check['only_in_records'][0]['amount']]);
    }

    public function test_it_can_be_taken_back(): void
    {
        $this->confirmed($this->from, self::SENT);
        $this->mark($this->row($this->from), $this->to)->assertOk();
        $url = "/api/transactions/{$this->row($this->from)->id}/transfer";

        $this->deleteJson($url)->assertOk()->assertJsonPath('data.is_transfer', false)->assertJsonPath('data.category.name', 'Uncategorized');
        $this->assertBooks('500.00', '0.00');
        $this->deleteJson($url)->assertConflict();

        $this->confirmed($this->to, self::RECEIVED);
        $this->mark($this->row($this->from), $this->to)->assertOk();
        $this->deleteJson("/api/transactions/{$this->row($this->to)->id}/transfer")->assertOk()->assertJsonPath('data.category.name', 'Uncategorized income');
        $this->assertBooks('500.00', '500.00');
        $this->assertSame(['2026-04-10', '2026-04-12'], array_map(
            fn (BankAccount $account) => $this->row($account)->journalEntry()->sole()->entry_date->toDateString(),
            [$this->from, $this->to],
        ));
        $this->assertSame(['0.00', '0.00'], $this->differences());
    }

    public function test_other_payments_are_left_alone(): void
    {
        $this->confirmed($this->from, self::SENT);
        $this->confirmed($this->to,
            ['01/04/2026', '01/04/2026', 'DEP TFR NEFT*WXYZ0001234*N2*TOO EARLY', null, '500.00', '800.00'],
            ['10/04/2026', '10/04/2026', 'DEP TFR NEFT*WXYZ0001234*N3*OTHER SUM', null, '500.01', '1,300.01'],
            ['10/04/2026', '10/04/2026', 'WDL TFR NEFT*WXYZ0001234*N4*WRONG WAY', '500.00', null, '800.01'],
        );

        $this->mark($this->row($this->from), $this->to)->assertOk()->assertJsonPath('data.is_matched', false);
    }

    public function test_only_between_my_own_accounts_and_never_in_a_closed_month(): void
    {
        $this->confirmed($this->from, self::SENT);
        $row = $this->row($this->from);
        $theirs = BankAccount::factory()->create();

        $this->mark($row, $theirs)->assertUnprocessable();
        $this->mark($row, $this->from)->assertUnprocessable();
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $this->mark($row, $this->to)->assertConflict();
        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Transfer'])->assertOk();
        $this->mark($row, $this->to)->assertOk();
        $this->getJson('/api/months/2026-04')->assertJsonPath('data.history.0.changes.to', $this->to->nickname);

        $this->deleteJson("/api/bank-accounts/{$this->to->id}")->assertConflict();
        $this->actingAs($this->registeredUser())->deleteJson("/api/transactions/{$row->id}/transfer")->assertNotFound();
    }
}
