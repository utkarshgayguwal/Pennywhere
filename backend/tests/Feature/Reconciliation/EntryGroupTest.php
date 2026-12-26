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

class EntryGroupTest extends TestCase
{
    use ImportsStatements;

    private const array SHOP = ['12/04/2026', '12/04/2026', 'WDL TFR POS*ABCD0001234*SHOP', '500.00', null, '1,500.00'];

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
    private function add(string $description, string $amount, string $category = 'Groceries', array $changes = []): int
    {
        return $this->postJson('/api/entries', [
            'direction' => 'out', 'amount' => $amount, 'date' => '2026-04-10', 'description' => $description,
            'account_id' => $this->bank->ledger_account_id, 'category_id' => $this->category($category), ...$changes,
        ])->assertCreated()->json('data.id');
    }

    private function category(string $name): int
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole()->id;
    }

    private function statement(array ...$rows): int
    {
        $import = $this->import($this->bank, $rows);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        return $import->id;
    }

    private function row(string $text = 'SHOP'): BankTransaction
    {
        return $this->bank->transactions()->where('narration', 'like', "%{$text}%")->sole();
    }

    /** @return array<string, mixed>|null the bank row that this entry and others add up to */
    private function suggested(int $entry): ?array
    {
        return collect($this->getJson('/api/transactions?by_hand=1')->json('data'))->firstWhere(fn (array $item) => $item['by_hand'] && $item['id'] === $entry)['group'];
    }

    private function url(): string
    {
        return "/api/transactions/{$this->row()->id}/entries";
    }

    private function assertBooks(string $spent, string $difference): void
    {
        $this->getJson('/api/dashboard/widgets/spent?from=2026-04-01&to=2026-04-30')->assertJsonPath('data.amount', $spent);
        $this->assertSame($difference, app(BankBalanceCheck::class)->at($this->user, Period::month('2026-04')->to)[0]['difference']);
        $balances = app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31');
        $this->assertSame($balances['total_debit'], $balances['total_credit']);
    }

    public function test_several_entries_become_one_payment_split_between_their_categories(): void
    {
        $vegetables = $this->add('Vegetables', '200');
        $milk = $this->add('Milk', '100.50', changes: ['date' => '2026-04-11']);
        $petrol = $this->add('Petrol', '199.50', 'Fuel');
        $this->putJson("/api/entries/{$milk}/tags", ['tags' => ['Trip']])->assertOk();
        $import = $this->statement(['01/04/2026', '01/04/2026', 'ATM CASH 1', '100.00', null, '2,000.00'], self::SHOP);

        $this->getJson("/api/imports/{$import}")->assertJsonPath('data.look_alikes', 3);
        $group = $this->suggested($milk);
        $this->assertSame($this->row()->id, $group['id']);
        $this->assertSame([$vegetables, $petrol, $milk], array_column($group['entries'], 'id'));
        $this->assertBooks('1000.00', '-500.00');

        $this->postJson($this->url(), ['entry_ids' => [$vegetables, $milk, $petrol]])->assertOk();

        $this->assertBooks('500.00', '0.00');
        $this->assertSame(0, JournalEntry::whereKey([$vegetables, $milk, $petrol])->count());
        $this->getJson("/api/imports/{$import}")->assertJsonPath('data.look_alikes', 0);
        // Found by the user's own words, and among what was added by hand.
        $this->getJson('/api/transactions?by_hand=1&search=vegetab')->assertJsonCount(1, 'data')->assertJson(['data' => [[
            'id' => $this->row()->id, 'amount' => '500.00', 'entry' => null, 'tags' => [['name' => 'Trip']],
            'parts' => [['category' => ['name' => 'Groceries'], 'amount' => '300.50'], ['category' => ['name' => 'Fuel'], 'amount' => '199.50']],
            'grouped_entries' => [['description' => 'Vegetables', 'amount' => '200.00'], ['description' => 'Petrol', 'amount' => '199.50'], ['description' => 'Milk', 'amount' => '100.50']],
        ]]]);
        $this->postJson($this->url(), ['entry_ids' => [$vegetables, $milk]])->assertConflict();
    }

    public function test_it_can_be_taken_back(): void
    {
        $ids = [$this->add('Vegetables', '200'), $this->add('Petrol', '300', 'Fuel', ['date' => '2026-04-13'])];
        $this->statement(self::SHOP);
        $this->deleteJson($this->url())->assertConflict();
        $this->postJson($this->url(), ['entry_ids' => $ids])->assertOk();

        $this->deleteJson($this->url())->assertOk();

        // The first one is from before the statement starts, so the opening balance already holds it.
        $this->assertBooks('1000.00', '-300.00');
        $back = $this->user->journalEntries()->where('source', 'manual')->orderBy('id')->get();
        $this->assertSame([['Vegetables', '2026-04-10'], ['Petrol', '2026-04-13']], $back->map(fn (JournalEntry $entry) => [$entry->description, $entry->entry_date->toDateString()])->all());
        $this->assertSame($this->row()->id, $this->suggested($back[0]->id)['id'] ?? null);
        $this->getJson('/api/transactions?search=shop')->assertJsonCount(2, 'data.0.parts')->assertJsonPath('data.0.grouped_entries', []);

        // The bank row is still split, and can be joined again.
        $this->postJson($this->url(), ['entry_ids' => $back->modelKeys()])->assertOk();
        $this->assertBooks('500.00', '0.00');
    }

    public function test_nothing_is_suggested_when_it_is_not_clear(): void
    {
        $first = $this->add('One', '200');
        $this->add('Two', '300');
        $this->add('Three', '300');
        $cash = $this->add('Cash', '150', changes: ['account_id' => $this->category('Cash'), 'date' => '2026-04-20']);
        $this->add('More cash', '100', changes: ['account_id' => $this->category('Cash'), 'date' => '2026-04-20']);
        $this->statement(self::SHOP, ['20/04/2026', '20/04/2026', 'WDL TFR POS*ABCD0001234*OTHER', '250.00', null, '1,250.00']);

        // Either of the two of 300 can be the other part. And cash that adds up to a bank row is often chance.
        $this->assertNull($this->suggested($first));
        $this->assertNull($this->suggested($cash));

        // The user can still choose.
        $this->getJson("/api/entries/{$first}/groups")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->row()->id)->assertJsonPath('data.0.entries.*.description', ['One', 'Two', 'Three']);
        $this->getJson("/api/entries/{$cash}/groups")->assertJsonPath('data.0.id', $this->row('OTHER')->id);
    }

    public function test_only_entries_that_fit_and_add_up_are_taken(): void
    {
        $this->statement(self::SHOP);
        $one = $this->add('One', '200');
        $short = $this->add('Short', '299.99');
        $early = $this->add('Early', '300', changes: ['date' => '2026-04-04']);
        $income = $this->add('Income', '300', 'Salary', ['direction' => 'in']);

        foreach ([$short, $early, $income, 999999] as $other) {
            $this->postJson($this->url(), ['entry_ids' => [$one, $other]])->assertConflict();
        }

        $this->postJson($this->url(), ['entry_ids' => [$one]])->assertUnprocessable();
        $this->postJson($this->url(), ['entry_ids' => [$one, $one]])->assertUnprocessable();
        $this->assertSame(4, $this->user->journalEntries()->where('source', 'manual')->count());
    }

    public function test_a_closed_month_is_refused_and_the_change_is_noted(): void
    {
        $ids = [$this->add('One', '200', changes: ['date' => '2026-05-01']), $this->add('Two', '300', changes: ['date' => '2026-05-02'])];
        $this->statement(['28/04/2026', '28/04/2026', 'WDL TFR POS*ABCD0001234*SHOP', '500.00', null, '1,500.00']);
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $this->postJson($this->url(), ['entry_ids' => $ids])->assertConflict();

        $this->postJson('/api/months/2026-04/reopen', ['reason' => 'Shop'])->assertOk();
        $this->postJson($this->url(), ['entry_ids' => $ids])->assertOk();
        $this->getJson('/api/months/2026-04')->assertJsonPath('data.history.0.action', 'entry_matched')
            ->assertJsonPath('data.history.0.changes.description', 'One and Two');
    }

    public function test_another_user_can_neither_see_nor_group(): void
    {
        $ids = [$this->add('One', '200'), $this->add('Two', '300')];
        $this->statement(self::SHOP);

        $other = $this->registeredUser();
        $theirs = $this->import($this->sbiAccount($other), [self::SHOP]);
        $this->postJson("/api/imports/{$theirs->id}/confirm")->assertOk();
        $this->postJson("/api/transactions/{$theirs->transactions()->sole()->id}/entries", ['entry_ids' => $ids])->assertConflict();
        $this->postJson($this->url(), ['entry_ids' => $ids])->assertNotFound();
        $this->deleteJson($this->url())->assertNotFound();
        $this->getJson("/api/entries/{$ids[0]}/groups")->assertNotFound();
    }

    public function test_other_screens_respect_the_entries_that_are_kept(): void
    {
        $other = $this->sbiAccount($this->user);
        $spare = $this->sbiAccount($this->user);
        $gone = $this->postJson('/api/categories', ['name' => 'Dairy', 'kind' => 'expense'])->assertCreated()->json('data.id');
        $elsewhere = ['account_id' => $spare->ledger_account_id, 'date' => '2026-04-12'];
        $ids = [$this->add('One', '200', 'Dairy', $elsewhere), $this->add('Two', '300', 'Dairy', $elsewhere)];
        $this->statement(self::SHOP);
        $this->postJson($this->url(), ['entry_ids' => $ids])->assertOk();

        $this->postJson("/api/transactions/{$this->row()->id}/transfer", ['bank_account_id' => $other->id])->assertConflict();
        $this->deleteJson("/api/bank-accounts/{$spare->id}")->assertConflict();
        $this->patchJson("/api/transactions/{$this->row()->id}", ['category_id' => $this->category('Fuel')])->assertOk();
        $this->deleteJson("/api/categories/{$gone}")->assertConflict();
        $this->postJson("/api/categories/{$gone}/merge", ['into_id' => $this->category('Groceries')])->assertOk();

        $this->deleteJson($this->url())->assertOk();
        $this->getJson('/api/transactions?search=One')->assertJsonPath('data.0.category.name', 'Groceries');
        $this->assertBooks('1000.00', '0.00');
    }
}
