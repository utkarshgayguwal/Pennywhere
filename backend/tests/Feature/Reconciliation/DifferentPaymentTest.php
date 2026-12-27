<?php

namespace Tests\Feature\Reconciliation;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\DifferentPayment;
use App\Models\User;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class DifferentPaymentTest extends TestCase
{
    use ImportsStatements;

    private User $user;

    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->bank = $this->sbiAccount($this->user);
        $this->actingAs($this->user);
        $import = $this->import($this->bank, [
            ['12/04/2026', '12/04/2026', 'WDL TFR POS*ABCD0001234*PUMP', '500.00', null, '1,500.00'],
            ['14/04/2026', '14/04/2026', 'WDL TFR POS*ABCD0001234*SHOP', '500.00', null, '1,000.00'],
        ]);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
    }

    private function add(string $amount): int
    {
        return $this->postJson('/api/entries', [
            'direction' => 'out', 'amount' => $amount, 'date' => '2026-04-11', 'description' => 'Sample',
            'account_id' => $this->bank->ledger_account_id, 'category_id' => $this->user->ledgerAccounts()->where('name', 'Fuel')->sole()->id,
        ])->assertCreated()->json('data.id');
    }

    private function row(string $text): int
    {
        return $this->bank->transactions()->where('narration', 'like', "%{$text}%")->sole()->id;
    }

    /** @return array<string, mixed> */
    private function item(int $entry): array
    {
        return collect($this->getJson('/api/transactions?by_hand=1')->json('data'))->firstWhere('id', $entry);
    }

    public function test_the_app_stops_asking_about_that_row_only(): void
    {
        $entry = $this->add('500');
        [$pump, $shop] = [$this->row('PUMP'), $this->row('SHOP')];
        $import = BankTransaction::find($pump)->statement_import_id;
        $spent = fn () => $this->getJson('/api/dashboard/widgets/spent?from=2026-04-01&to=2026-04-30')->json('data.amount');
        $before = $spent();
        $this->assertSame([$pump, $shop], array_column($this->item($entry)['look_alikes'], 'id'));

        $this->postJson("/api/transactions/{$pump}/different", ['entry_ids' => [$entry]])->assertOk();
        // Twice is no problem.
        $this->postJson("/api/transactions/{$pump}/different", ['entry_ids' => [$entry]])->assertOk();
        $this->assertSame([$shop], array_column($this->item($entry)['look_alikes'], 'id'));
        $this->getJson("/api/imports/{$import}")->assertJsonPath('data.look_alikes', 1);

        $this->postJson("/api/transactions/{$shop}/different", ['entry_ids' => [$entry]])->assertOk();
        $this->assertSame([], $this->item($entry)['look_alikes']);
        $this->getJson("/api/imports/{$import}")->assertJsonPath('data.look_alikes', 0);
        $this->assertSame($before, $spent());

        // Another entry is asked about as usual.
        $this->assertCount(2, $this->item($this->add('500'))['look_alikes']);
    }

    public function test_it_can_be_undone(): void
    {
        $entry = $this->add('500');
        $pump = $this->row('PUMP');
        $this->postJson("/api/transactions/{$pump}/different", ['entry_ids' => [$entry]])->assertOk();
        $this->deleteJson("/api/transactions/{$pump}/different", ['entry_ids' => [$entry]])->assertOk();

        $this->assertContains($pump, array_column($this->item($entry)['look_alikes'], 'id'));
        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $pump])->assertOk();
    }

    public function test_a_set_of_entries_is_not_suggested_again(): void
    {
        [$first, $second] = [$this->add('200'), $this->add('300')];
        $row = $this->item($first)['group']['id'];

        $this->postJson("/api/transactions/{$row}/different", ['entry_ids' => [$first, $second]])->assertOk();
        // The other row of the same amount is another question.
        $other = $this->item($first)['group']['id'];
        $this->assertNotSame($row, $other);
        $this->postJson("/api/transactions/{$other}/different", ['entry_ids' => [$first, $second]])->assertOk();
        $this->assertSame([null, null], [$this->item($first)['group'], $this->item($second)['group']]);

        // The first and a new one add up too, which was never answered.
        $third = $this->add('300');
        $this->assertSame([$first, $third], array_column($this->item($third)['group']['entries'], 'id'));
        // The user can still choose any of them.
        $this->postJson("/api/transactions/{$row}/entries", ['entry_ids' => [$first, $second]])->assertOk();
    }

    public function test_others_can_not_answer(): void
    {
        $entry = $this->add('500');
        $pump = $this->row('PUMP');
        $other = $this->registeredUser();

        $this->actingAs($other)->postJson("/api/transactions/{$pump}/different", ['entry_ids' => [$entry]])->assertNotFound();
        $theirs = $this->sbiAccount($other);
        $import = $this->import($theirs, [['12/04/2026', '12/04/2026', 'WDL TFR POS*ABCD0001234*PUMP', '500.00', null, '1,500.00']]);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
        $this->postJson('/api/transactions/'.$theirs->transactions()->sole()->id.'/different', ['entry_ids' => [$entry]])->assertUnprocessable();
        $this->assertSame(0, DifferentPayment::count());
    }
}
