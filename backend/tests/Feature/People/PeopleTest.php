<?php

namespace Tests\Feature\People;

use App\Enums\EntrySource;
use App\Http\Resources\Access\SharedTransactionResource;
use App\Models\AccountingPeriod;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\GeneralLedger;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class PeopleTest extends TestCase
{
    use ImportsStatements, MakesPayments;

    private const string JUNE = '?from=2026-06-01&to=2026-06-30';

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 12:00:00');
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
        $this->actingAs($this->user);
    }

    private function person(string $name = 'Asha Sample', ?string $opening = null): int
    {
        return $this->postJson('/api/people', ['name' => $name, 'opening' => $opening])->assertCreated()->json('data.id');
    }

    private function idOf(string $account): int
    {
        return $this->user->ledgerAccounts()->where('name', $account)->sole()->id;
    }

    private function entry(string $direction, string $amount, int $account, int $category): TestResponse
    {
        return $this->postJson('/api/entries', ['direction' => $direction, 'amount' => $amount, 'date' => '2026-06-10', 'description' => 'Sample', 'account_id' => $account, 'category_id' => $category]);
    }

    /** @return array<string, string> name => balance */
    private function balances(): array
    {
        $trial = app(GeneralLedger::class)->trialBalance($this->user, '2026-12-31');
        $this->assertSame($trial['total_debit'], $trial['total_credit']);

        return array_column($this->getJson('/api/people')->assertOk()->json('data.people'), 'balance', 'name');
    }

    private function widget(string $type): array
    {
        return $this->getJson("/api/dashboard/widgets/{$type}".self::JUNE)->assertOk()->json('data');
    }

    public function test_money_lent_and_given_back_is_neither_spending_nor_income(): void
    {
        $asha = $this->person();
        $this->entry('out', '2000', $this->idOf('Cash'), $asha)->assertCreated()->assertJsonPath('data.category.name', 'Asha Sample');
        $this->entry('in', '500.50', $this->idOf('Cash'), $asha)->assertCreated();

        $this->getJson('/api/people')->assertOk()->assertJson(['data' => [
            'owed_to_you' => '1499.50', 'you_owe' => '0.00',
            'people' => [['id' => $asha, 'name' => 'Asha Sample', 'balance' => '1499.50', 'opening' => '0.00', 'payments' => 2, 'last_on' => '2026-06-10']],
        ]]);
        $this->assertSame(['0.00', '0.00'], [$this->widget('spent')['amount'], $this->widget('earned')['amount']]);
        $this->assertSame(['-1499.50', '1499.50'], [$this->widget('free_to_spend')['amount'], $this->widget('free_to_spend')['lent']]);
    }

    public function test_someone_who_paid_for_the_user_is_owed(): void
    {
        $asha = $this->person();
        $this->entry('out', '300', $asha, $this->idOf('Eating out'))->assertCreated();

        $this->assertSame(['Asha Sample' => '-300.00'], $this->balances());
        // It is spent, but the money has not left yet.
        $this->assertSame(['300.00', '0.00'], [$this->widget('spent')['amount'], $this->widget('free_to_spend')['amount']]);
        $this->entry('out', '300', $asha, $asha)->assertUnprocessable();
        // The link on the person leads to it.
        $this->getJson("/api/transactions?category_id={$asha}")->assertJsonCount(1, 'data')->assertJsonPath('meta.money_out', '300.00');
    }

    public function test_a_bank_payment_can_be_shared_between_people(): void
    {
        [$asha, $ravi] = [$this->person(), $this->person('Ravi Sample')];
        $this->pay($this->account, 'Sample Cafe', 'Eating out', '900.00', ['2026-06-05']);
        $row = BankTransaction::sole();

        $this->putJson("/api/transactions/{$row->id}/split", ['parts' => [
            ['category_id' => $this->idOf('Eating out'), 'amount' => '300'], ['category_id' => $asha, 'amount' => '300'], ['category_id' => $ravi, 'amount' => '300'],
        ]])->assertOk();

        $this->assertSame(['Asha Sample' => '300.00', 'Ravi Sample' => '300.00'], $this->balances());
        $this->assertSame('300.00', $this->widget('spent')['amount']);
        $this->getJson("/api/transactions?category_id={$asha}")->assertJsonPath('meta.money_out', '300.00');

        // The whole payment to one person.
        $this->pay($this->account, 'Ravi S', 'Uncategorized', '50.00', ['2026-06-06']);
        $this->patchJson('/api/transactions/'.BankTransaction::latest('id')->first()->id, ['category_id' => $ravi])->assertOk();
        $this->assertSame('350.00', $this->balances()['Ravi Sample']);
    }

    public function test_a_shop_paid_for_someone_is_only_remembered_when_asked(): void
    {
        $asha = $this->person();
        $shop = $this->pay($this->account, 'Sample Cafe', 'Eating out', '900.00', ['2026-06-05']);
        $url = '/api/transactions/'.BankTransaction::sole()->id;

        $this->patchJson($url, ['category_id' => $asha])->assertOk();
        $this->assertNull($shop->fresh()->default_ledger_account_id);

        $this->patchJson($url, ['category_id' => $asha, 'remember' => true])->assertOk();
        $this->assertSame($asha, $shop->fresh()->default_ledger_account_id);
    }

    public function test_what_was_owed_before_the_records(): void
    {
        $asha = $this->person('Asha Sample', '1000');
        $ravi = $this->person('Ravi Sample', '-250.5');
        $this->assertSame(['Asha Sample' => '1000.00', 'Ravi Sample' => '-250.50'], $this->balances());

        // Nothing moved this month.
        $this->assertSame('0.00', $this->widget('free_to_spend')['lent']);
        $this->getJson('/api/reports/money-flow'.self::JUNE)->assertJsonPath('data.total', '0.00');

        $this->travelTo('2026-07-01 12:00:00');
        $this->patchJson("/api/people/{$asha}", ['name' => 'Asha', 'opening' => '-20'])->assertOk();
        $this->patchJson("/api/people/{$ravi}", ['name' => 'Ravi Sample', 'opening' => null])->assertOk();
        $this->assertSame(['Asha' => '-20.00', 'Ravi Sample' => '0.00'], $this->balances());
        $this->assertSame(['2026-06-15'], JournalEntry::where('source', EntrySource::OpeningBalance)->pluck('entry_date')->map->toDateString()->all());
    }

    public function test_net_worth_counts_both_directions(): void
    {
        $asha = $this->person('Asha Sample', '1000');
        $this->person('Ravi Sample', '-250');
        $data = $this->getJson('/api/net-worth')->assertOk()->json('data');

        $this->assertSame(['1000.00', '250.00', '750.00'], [$data['owned'], $data['owed'], $data['net_worth']]);
        $people = array_column(array_filter($data['accounts'], fn (array $account) => $account['is_person']), null, 'name');
        $this->assertSame(['asset', '1000.00'], [$people['Lent and borrowed > Asha Sample']['type'], $people['Lent and borrowed > Asha Sample']['amount']]);
        $this->assertSame(['liability', '250.00', false], [$people['Lent and borrowed > Ravi Sample']['type'], $people['Lent and borrowed > Ravi Sample']['amount'], $people['Lent and borrowed > Ravi Sample']['needs_value']]);
        $this->assertNotContains('Lent and borrowed', array_column($data['accounts'], 'name'));

        $this->putJson("/api/net-worth/accounts/{$asha}", ['amount' => '5', 'date' => '2026-06-01'])->assertUnprocessable();
        $this->assertNotContains('Lent and borrowed > Asha Sample', array_column($this->getJson('/api/goals')->json('data.accounts'), 'name'));
        $this->postJson('/api/goals', ['name' => 'Trip', 'ledger_account_id' => $asha, 'target_amount' => '10', 'target_date' => null, 'counts_all' => true])->assertJsonValidationErrorFor('ledger_account_id');
    }

    public function test_the_money_flow_report_names_them_apart(): void
    {
        $asha = $this->person();
        $this->entry('out', '700', $this->idOf('Cash'), $asha);
        $this->getJson('/api/reports/money-flow'.self::JUNE)->assertJsonPath('data.out.0.kind', 'to_people')->assertJsonPath('data.out.0.amount', '700.00');

        $this->entry('in', '900', $this->idOf('Cash'), $asha);
        $this->getJson('/api/reports/money-flow'.self::JUNE)->assertJsonPath('data.in.0.kind', 'from_people')->assertJsonPath('data.in.0.amount', '200.00');
    }

    public function test_people_can_be_chosen_but_their_heading_can_not(): void
    {
        $this->assertNotContains('person', array_column($this->getJson('/api/category-choices')->json('data'), 'group'));
        $asha = $this->person();
        $choices = array_filter($this->getJson('/api/category-choices')->json('data'), fn (array $choice) => $choice['group'] === 'person');

        $this->assertSame([$asha], array_values(array_column($choices, 'id')));
        $this->entry('out', '5', $this->idOf('Cash'), $this->idOf('Lent and borrowed'))->assertUnprocessable();
        $this->assertNotContains('Asha Sample', array_column($this->getJson('/api/categories')->json('data'), 'name'));
    }

    public function test_a_name_is_used_once_and_a_person_with_payments_stays(): void
    {
        $asha = $this->person('Asha Sample', '100');
        $ravi = $this->person('Ravi Sample', '100');
        $this->postJson('/api/people', ['name' => 'asha sample'])->assertJsonValidationErrorFor('name');
        $this->patchJson("/api/people/{$asha}", ['name' => 'Asha Sample', 'opening' => '100'])->assertOk();
        $this->postJson('/api/people', ['name' => 'X', 'opening' => '1.234'])->assertJsonValidationErrorFor('opening');

        $this->entry('out', '5', $this->idOf('Cash'), $asha);
        $this->deleteJson("/api/people/{$asha}")->assertConflict();
        $this->deleteJson("/api/people/{$ravi}")->assertNoContent();
        // What was refused changed nothing.
        $this->assertSame(['Asha Sample' => '105.00'], $this->balances());
    }

    public function test_a_closed_month_keeps_what_was_owed(): void
    {
        $asha = $this->person('Asha Sample', '100');
        AccountingPeriod::forceCreate(['user_id' => $this->user->id, 'year' => 2026, 'month' => 6, 'closed_at' => now(), 'status' => 'closed']);

        $this->patchJson("/api/people/{$asha}", ['name' => 'Asha', 'opening' => '100'])->assertOk();
        $this->patchJson("/api/people/{$asha}", ['name' => 'Asha', 'opening' => '90'])->assertConflict();
        $this->assertSame(['Asha' => '100.00'], $this->balances());
    }

    public function test_the_dashboard_block_leaves_out_settled_people(): void
    {
        $this->person('Asha Sample', '100');
        $this->person('Ravi Sample', '-300');
        $this->person('Settled Sample');
        $data = $this->widget('people');

        $this->assertSame(['100.00', '300.00', 2, ['Ravi Sample', 'Asha Sample']], [$data['owed_to_you'], $data['you_owe'], $data['count'], array_column($data['items'], 'name')]);
    }

    public function test_others_can_not_see_or_use_a_person(): void
    {
        $asha = $this->person('Asha Sample', '100');
        $this->actingAs($other = $this->registeredUser());

        $this->getJson('/api/people')->assertJsonPath('data.people', []);
        $this->patchJson("/api/people/{$asha}", ['name' => 'X'])->assertNotFound();
        $this->deleteJson("/api/people/{$asha}")->assertNotFound();
        $this->patchJson('/api/people/'.$other->ledgerAccounts()->where('name', 'Cash')->sole()->id, ['name' => 'X'])->assertNotFound();
        $this->entry('out', '5', $other->ledgerAccounts()->where('name', 'Cash')->sole()->id, $asha)->assertUnprocessable();
        $this->assertSame(1, LedgerAccount::people()->count());
    }

    public function test_an_admin_with_permission_does_not_see_the_name(): void
    {
        $asha = $this->person();
        $entry = JournalEntry::with('ownAccount', 'lines.ledgerAccount')->find($this->entry('out', '5', $this->idOf('Cash'), $asha)->json('data.id'));

        $shared = json_encode((new SharedTransactionResource($entry))->resolve());
        $this->assertStringContainsString('Lent or borrowed', $shared);
        $this->assertStringNotContainsString('Asha', $shared);
    }
}
