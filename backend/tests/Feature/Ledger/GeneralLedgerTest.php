<?php

namespace Tests\Feature\Ledger;

use App\Models\BankAccount;
use App\Models\LedgerAccount;
use App\Models\User;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class GeneralLedgerTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
        $this->postJson("/api/imports/{$this->import($this->account, $this->aprilRows())->id}/confirm")->assertOk();
    }

    /** @return array<string, array{?string, ?string}> name => debit and credit */
    private function balances(string $date): array
    {
        $data = $this->getJson("/api/ledger/trial-balance?date={$date}")->assertOk()->json('data');
        $this->assertSame($data['total_debit'], $data['total_credit']);

        return collect($data['accounts'])->mapWithKeys(fn (array $row) => [$row['name'] => [$row['debit'], $row['credit']]])->all();
    }

    public function test_the_trial_balance_has_every_balance_on_its_side(): void
    {
        $this->assertSame([
            $this->account->ledgerAccount->name => ['55750.00', null],
            'Cash' => ['4000.00', null],
            'Opening balances' => [null, '10000.00'],
            'Uncategorized income' => [null, '50000.00'],
            'Uncategorized' => ['250.00', null],
        ], $this->balances('2026-04-30'));
    }

    public function test_it_is_about_the_end_of_the_chosen_day(): void
    {
        $this->assertSame('9750.00', $this->balances('2026-04-02')[$this->account->ledgerAccount->name][0]);
        $this->assertSame([], $this->balances('2026-03-31'));
        $this->getJson('/api/ledger/trial-balance?date=30-04-2026')->assertUnprocessable();
    }

    public function test_an_account_lists_its_entries_with_a_running_balance(): void
    {
        $reply = $this->getJson("/api/ledger/accounts/{$this->account->ledger_account_id}?from=2026-04-02&to=2026-04-30")->assertOk()->json();

        $this->assertSame(['9750.00', '50000.00', '4000.00', '55750.00'], [$reply['meta']['opening'], $reply['meta']['debit'], $reply['meta']['credit'], $reply['meta']['closing']]);
        $this->assertSame(['59750.00', '57750.00', '55750.00'], array_column($reply['data'], 'balance'));
        $this->assertSame(['50000.00', '0.00'], [$reply['data'][0]['debit'], $reply['data'][0]['credit']]);
        $this->assertSame('Uncategorized income', $reply['data'][0]['other_accounts'][0]['name']);
        $this->assertSame([['import_id' => $this->account->imports()->value('id'), 'account' => $this->account->nickname, 'page' => 1]], $reply['data'][0]['statements']);
    }

    public function test_the_balance_carries_on_over_pages(): void
    {
        $rows = [];

        for ($number = 1; $number <= 55; $number++) {
            $rows[] = ['05/05/2026', '05/05/2026', "ATM CASH {$number}", '10.00', null, number_format(55750 - 10 * $number, 2)];
        }

        $this->postJson("/api/imports/{$this->import($this->account, $rows)->id}/confirm")->assertOk();

        $this->getJson("/api/ledger/accounts/{$this->account->ledger_account_id}?from=2026-05-01&to=2026-05-31&page=2")->assertOk()
            ->assertJsonPath('meta.total', 55)
            ->assertJsonPath('data.0.balance', '55240.00')
            ->assertJsonPath('data.4.balance', '55200.00');
    }

    public function test_nobody_else_can_read_my_books(): void
    {
        $this->actingAs($this->registeredUser()->assignRole('admin'));

        $this->assertSame([], $this->balances('2026-04-30'));
        $this->getJson("/api/ledger/accounts/{$this->account->ledger_account_id}?from=2026-04-01&to=2026-04-30")->assertNotFound();
        $this->getJson('/api/ledger/accounts/'.LedgerAccount::max('id') + 1 .'?from=2026-04-01&to=2026-04-30')->assertNotFound();
    }
}
