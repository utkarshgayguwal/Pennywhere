<?php

namespace Tests\Feature\Ledger;

use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class MonthCloseTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
    }

    private function confirm(array $rows, ?BankAccount $account = null): TestResponse
    {
        return $this->postJson("/api/imports/{$this->import($account ?? $this->account, $rows)->id}/confirm");
    }

    private function closeApril(): void
    {
        $this->confirm($this->aprilRows())->assertOk();
        $this->postJson('/api/months/2026-04/close')->assertOk()->assertJsonPath('data.status', 'closed');
    }

    private function category(string $name): LedgerAccount
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole();
    }

    public function test_a_month_shows_what_to_look_at_and_can_be_closed(): void
    {
        $this->confirm($this->aprilRows())->assertOk();
        $this->import($this->account, [['28/04/2026', '28/04/2026', 'ATM CASH 9', '750.00', null, '55,000.00']]);

        $this->getJson('/api/months/2026-04')->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.accounts.0.difference', '0.00')
            ->assertJsonPath('data.needs_review', fn (int $count) => $count > 0)
            ->assertJsonPath('data.waiting_statements', 1)
            ->assertJsonPath('data.history', []);

        $this->postJson('/api/months/2026-04/close')->assertOk()
            ->assertJsonPath('data.status', 'closed')
            ->assertJsonPath('data.history.0.action', 'month_closed');
        $this->postJson('/api/months/2026-04/close')->assertConflict();

        $months = collect($this->getJson('/api/months')->assertOk()->json('data'));
        $this->assertSame(['month' => '2026-04', 'status' => 'closed'], array_slice($months->last(), 0, 2));
        $this->assertSame('open', $months->first()['status']);
        $this->assertFalse($months->first()['has_ended']);
    }

    public function test_nothing_in_a_closed_month_can_change(): void
    {
        $this->closeApril();
        $rows = BankTransaction::orderBy('id')->pluck('id');
        $mess = $this->category('Mess')->id;
        $before = $this->user->journalEntries()->with('lines')->get()->toArray();

        $this->patchJson("/api/transactions/{$rows[0]}", ['category_id' => $mess])->assertConflict()
            ->assertJsonPath('message', 'April 2026 is closed, so nothing in it can change. Reopen it on the Month close screen first.');
        $this->patchJson('/api/transactions', ['ids' => $rows->all(), 'category_id' => $mess])->assertConflict();

        $late = $this->confirm([['28/04/2026', '28/04/2026', 'ATM CASH 9', '750.00', null, '55,000.00']]);
        $late->assertConflict();
        $this->deleteJson('/api/imports/'.$this->account->imports()->latest('id')->value('id'))->assertNoContent();

        // An older statement would move the opening balance, which is in April.
        $this->confirm([['28/03/2026', '28/03/2026', 'ATM CASH 8', '1.00', null, '10,000.00']])->assertConflict();

        $this->assertSame($before, $this->user->journalEntries()->with('lines')->get()->toArray());
    }

    public function test_merging_a_category_used_in_a_closed_month_is_refused(): void
    {
        $this->confirm($this->aprilRows())->assertOk();
        $this->patchJson('/api/transactions/'.BankTransaction::orderBy('id')->value('id'), ['category_id' => $this->category('Mess')->id])->assertOk();
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $url = "/api/categories/{$this->category('Mess')->id}";

        $this->postJson("{$url}/merge", ['into_id' => $this->category('Groceries')->id])->assertConflict();
        $this->patchJson($url, ['name' => 'Tiffin'])->assertOk();
        $this->assertSame(1, $this->category('Tiffin')->journalLines()->count());
    }

    public function test_the_account_can_be_renamed_and_other_months_stay_open(): void
    {
        $this->closeApril();

        $this->patchJson("/api/bank-accounts/{$this->account->id}", ['nickname' => 'Main'])->assertOk();
        $this->assertDatabaseHas('journal_entries', ['description' => 'Opening balance of Main']);
        $this->confirm([['02/05/2026', '02/05/2026', 'ATM CASH 5', '750.00', null, '55,000.00']])->assertOk();
        $this->assertSame(1, AuditLog::count());
    }

    public function test_a_typed_opening_balance_in_a_closed_month_is_locked(): void
    {
        $other = BankAccount::factory()->for($this->user)->create();
        $url = "/api/bank-accounts/{$other->id}";
        $this->actingAs($this->user)->patchJson($url, ['opening_balance' => '10', 'opening_date' => '2026-04-02'])->assertOk();
        $this->closeApril();

        $this->patchJson($url, ['opening_balance' => '20'])->assertConflict();
        $this->patchJson($url, ['opening_date' => '2026-05-02'])->assertConflict();
        $this->deleteJson($url)->assertConflict();
    }

    public function test_the_second_half_of_a_transfer_cannot_change_a_closed_month(): void
    {
        $this->confirm([['30/04/2026', '30/04/2026', 'WDL TFR UPI/DR/400000000009/ME/SBIN/me@ok/UPI', '10.00', null, '90.00']])->assertOk();
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $received = [['01/05/2026', '01/05/2026', 'DEP TFR UPI/CR/400000000009/ME/SBIN/me@ok/UPI', null, '10.00', '20.00']];
        $other = $this->sbiAccount($this->user);

        $this->confirm($received, $other)->assertConflict();
        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Transfer'])->assertOk();
        $this->postJson('/api/imports/'.$other->imports()->value('id').'/confirm')->assertOk();
        $this->getJson('/api/months/2026-04')->assertJsonPath('data.history.0.changes.to', $other->nickname);
    }

    public function test_reopening_needs_a_reason_and_later_changes_are_listed(): void
    {
        $this->closeApril();
        $this->postJson('/api/months/2026-04/reopen')->assertUnprocessable()->assertJsonStructure(['errors' => ['reason']]);
        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Lunch was in the wrong category'])->assertOk()->assertJsonPath('data.status', 'reopened');
        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Again'])->assertConflict();

        $row = BankTransaction::orderBy('id')->value('id');
        $this->patchJson("/api/transactions/{$row}", ['category_id' => $this->category('Mess')->id])->assertOk();
        $this->patchJson("/api/transactions/{$row}", ['category_id' => $this->category('Mess')->id])->assertOk();
        $this->confirm([['28/04/2026', '28/04/2026', 'ATM CASH 9', '750.00', null, '55,000.00']])->assertOk();
        $this->postJson('/api/months/2026-04/close')->assertOk();

        $history = $this->getJson('/api/months/2026-04')->json('data.history');
        $this->assertSame(['month_closed', 'statement_added', 'category_changed', 'month_reopened', 'month_closed'], array_column($history, 'action'));
        $this->assertEquals(['from' => 'Uncategorized', 'to' => 'Mess'], $history[2]['changes']);
        $this->assertSame('250.00', $history[2]['transaction']['amount']);
        $this->assertSame('Lunch was in the wrong category', $history[3]['changes']['reason']);
    }

    public function test_a_month_that_does_not_agree_with_the_bank_stays_open(): void
    {
        $this->confirm($this->aprilRows())->assertOk();
        $this->confirm([['10/06/2026', '10/06/2026', 'ATM CASH 5', '750.00', null, '40,000.00']])->assertOk();

        $this->postJson('/api/months/2026-04/close')->assertOk();
        $this->postJson('/api/months/2026-06/close')->assertConflict();
    }

    public function test_only_months_of_my_books_that_are_over(): void
    {
        $this->travelTo('2026-05-10');
        $this->confirm($this->aprilRows())->assertOk();

        $this->postJson('/api/months/2026-05/close')->assertConflict();
        $this->getJson('/api/months/2026-03')->assertNotFound();
        $this->postJson('/api/months/2026-06/close')->assertNotFound();
        $this->getJson('/api/months/2026-13')->assertNotFound();
        $this->postJson('/api/months/2026-04/close')->assertOk();
    }

    public function test_other_users_and_admins_cannot_reach_my_months(): void
    {
        $this->closeApril();

        $this->actingAs($this->registeredUser()->assignRole('admin'));
        $this->getJson('/api/months')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/months/2026-04')->assertNotFound();
        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'x'])->assertConflict();

        $this->actingAs($this->user)->getJson('/api/months/2026-04')->assertJsonPath('data.status', 'closed');
    }
}
