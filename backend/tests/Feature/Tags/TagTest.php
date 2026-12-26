<?php

namespace Tests\Feature\Tags;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\User;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class TagTest extends TestCase
{
    use ImportsStatements;

    private const array HOTEL = ['01/04/2026', '01/04/2026', 'WDL TFR UPI/DR/400000000001/SAMPLE HOTEL/YESB/paytmqr1@ok/UPI', '1,000.00', null, '9,000.00'];

    private const array CAFE = ['02/04/2026', '02/04/2026', 'WDL TFR UPI/DR/400000000002/SAMPLE CAFE/YESB/paytmqr2@ok/UPI', '200.00', null, '8,800.00'];

    private const array REFUND = ['05/04/2026', '05/04/2026', 'DEP TFR UPI/CR/400000000001/SAMPLE HOTEL/YESB/paytmqr1@ok/UPI', null, '1,000.00', '9,800.00'];

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
    }

    private function confirmed(BankAccount $account, array ...$rows): void
    {
        $this->postJson("/api/imports/{$this->import($account, $rows)->id}/confirm")->assertOk();
    }

    private function row(string $text): BankTransaction
    {
        return BankTransaction::where('user_id', $this->user->id)->where('narration', 'like', "%{$text}%")->sole();
    }

    private function category(string $name): int
    {
        return $this->user->ledgerAccounts()->where('name', $name)->sole()->id;
    }

    /** @param list<string> $tags */
    private function tag(BankTransaction $row, array $tags): void
    {
        $this->putJson("/api/transactions/{$row->id}/tags", ['tags' => $tags])->assertOk();
    }

    /** @return list<string> */
    private function tagsOf(BankTransaction $row): array
    {
        return $row->fresh()->journalEntry->tags->pluck('name')->all();
    }

    private function entry(array $changes = []): int
    {
        return $this->postJson('/api/entries', [
            'direction' => 'out', 'amount' => '300', 'date' => '2026-04-03', 'description' => 'Boat ride',
            'account_id' => $this->category('Cash'), 'category_id' => $this->category('Entertainment'), ...$changes,
        ])->assertCreated()->json('data.id');
    }

    public function test_a_tag_adds_up_spending_of_every_category(): void
    {
        $this->confirmed($this->account, self::HOTEL, self::CAFE);
        $this->patchJson("/api/transactions/{$this->row('HOTEL')->id}", ['category_id' => $this->category('Travel')])->assertOk();
        $this->patchJson("/api/transactions/{$this->row('CAFE')->id}", ['category_id' => $this->category('Eating out')])->assertOk();
        $entry = $this->entry();

        $this->postJson('/api/transactions/tags', ['ids' => [$this->row('HOTEL')->id, $this->row('CAFE')->id], 'tags' => ['Goa trip']])
            ->assertOk()->assertJsonPath('data.updated', 2);
        $this->putJson("/api/entries/{$entry}/tags", ['tags' => ['goa trip', 'Friends']])->assertOk();

        $this->getJson('/api/tags')->assertJsonCount(2, 'data')->assertJson(['data' => [1 => [
            'name' => 'Goa trip', 'spent' => '1500.00', 'count' => 3, 'from' => '2026-04-01', 'to' => '2026-04-03',
            'categories' => [['name' => 'Travel', 'amount' => '1000.00'], ['name' => 'Entertainment', 'amount' => '300.00'], ['name' => 'Food', 'amount' => '200.00']],
        ]]]);

        $id = $this->user->tags()->where('name', 'Goa trip')->sole()->id;
        $this->getJson("/api/transactions?tag_id={$id}")->assertJsonCount(3, 'data')->assertJsonPath('meta.money_out', '1500.00')->assertJsonPath('data.0.tags.1.name', 'Goa trip');
        $this->getJson("/api/transactions?tag_id={$id}&category_id={$this->category('Food')}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.tags.0.id', $id);
    }

    public function test_the_tags_of_a_payment_are_replaced_and_many_only_add(): void
    {
        $this->confirmed($this->account, self::HOTEL);
        $row = $this->row('HOTEL');
        $this->tag($row, ['One', 'Two']);
        $this->tag($row, ['Two', ' Three ']);
        $this->assertSame(['Three', 'Two'], $this->tagsOf($row));

        $this->postJson('/api/transactions/tags', ['ids' => [$row->id], 'tags' => ['One']])->assertOk();
        $this->assertSame(['One', 'Three', 'Two'], $this->tagsOf($row));

        $this->tag($row, []);
        $this->assertSame([], $this->tagsOf($row));
    }

    public function test_a_refund_takes_the_money_off_the_tag(): void
    {
        $this->confirmed($this->account, self::HOTEL, self::CAFE);
        $this->tag($this->row('HOTEL'), ['Trip']);
        $this->confirmed($this->account, self::REFUND);
        $this->getJson('/api/tags')->assertJsonPath('data.0.spent', '0.00')->assertJsonPath('data.0.count', 2);

        $this->tag($this->row('UPI/DR/400000000001'), ['Other']);
        $this->assertSame(['Other'], $this->tagsOf($this->row('UPI/CR')));
    }

    public function test_only_the_tagged_spending_counts_of_a_transfer_or_a_split(): void
    {
        $this->confirmed($this->account, self::HOTEL, self::CAFE);
        $this->tag($this->row('HOTEL'), ['Trip']);
        $this->tag($this->row('CAFE'), ['Trip']);
        $this->putJson("/api/transactions/{$this->row('HOTEL')->id}/split", ['parts' => [
            ['category_id' => $this->category('Travel'), 'amount' => '900'], ['category_id' => $this->category('Cash'), 'amount' => '100'],
        ]])->assertOk();
        $this->postJson("/api/transactions/{$this->row('CAFE')->id}/transfer", ['bank_account_id' => $this->sbiAccount($this->user)->id])->assertOk();

        $this->getJson('/api/tags')->assertJsonPath('data.0.spent', '900.00')->assertJsonPath('data.0.count', 2);
    }

    public function test_tags_stay_when_two_become_one_and_two_again(): void
    {
        $this->actingAs($this->user);
        $entry = $this->entry(['amount' => '1000', 'date' => '2026-04-01', 'account_id' => $this->account->ledger_account_id]);
        $this->putJson("/api/entries/{$entry}/tags", ['tags' => ['Mine']])->assertOk();
        $this->confirmed($this->account, self::HOTEL);
        $row = $this->row('HOTEL');
        $this->tag($row, ['Bank']);

        $this->postJson("/api/entries/{$entry}/match", ['transaction_id' => $row->id])->assertOk();
        $this->assertSame(['Bank', 'Mine'], $this->tagsOf($row));
        $this->deleteJson("/api/entries/{$entry}/match")->assertOk();
        $this->assertSame(['Bank', 'Mine'], $this->tagsOf($row));
    }

    public function test_both_sides_of_a_transfer_share_their_tags(): void
    {
        $other = $this->sbiAccount($this->user);
        $this->confirmed($this->account, ['10/04/2026', '10/04/2026', 'WDL TFR NEFT*ABCD0001234*N1*ME', '500.00', null, '1,500.00']);
        $this->confirmed($other, ['12/04/2026', '12/04/2026', 'DEP TFR NEFT*WXYZ0001234*N1*ME', null, '500.00', '800.00']);
        [$sent, $received] = [$this->row('WDL TFR NEFT'), $this->row('DEP TFR NEFT')];
        $this->tag($sent, ['A']);
        $this->tag($received, ['B']);

        $this->postJson("/api/transactions/{$sent->id}/transfer", ['bank_account_id' => $other->id])->assertOk();
        $this->assertSame(['A', 'B'], $this->tagsOf($received));
        $this->deleteJson("/api/transactions/{$sent->id}/transfer")->assertOk();
        $this->assertSame([['A', 'B'], ['A', 'B']], [$this->tagsOf($sent), $this->tagsOf($received)]);
    }

    public function test_it_can_be_renamed_and_deleted_without_touching_payments(): void
    {
        $this->confirmed($this->account, self::HOTEL);
        $this->tag($this->row('HOTEL'), ['Goa', 'Work']);
        $goa = $this->user->tags()->where('name', 'Goa')->sole();

        $this->patchJson("/api/tags/{$goa->id}", ['name' => 'work'])->assertJsonValidationErrors('name');
        $this->patchJson("/api/tags/{$goa->id}", ['name' => 'goa'])->assertOk();
        $this->deleteJson("/api/tags/{$goa->id}")->assertNoContent();
        $this->assertSame(['Work'], $this->tagsOf($this->row('HOTEL')));
    }

    public function test_a_closed_month_can_still_be_tagged(): void
    {
        $this->confirmed($this->account, self::HOTEL);
        $this->postJson('/api/months/2026-04/close')->assertOk();
        $this->tag($this->row('HOTEL'), ['Trip']);
        $this->assertSame(['Trip'], $this->tagsOf($this->row('HOTEL')));
    }

    public function test_wrong_tags_and_other_users_are_refused(): void
    {
        $this->confirmed($this->account, self::HOTEL);
        $row = $this->row('HOTEL');
        $this->tag($row, ['Trip']);
        $tag = $this->user->tags()->sole();

        foreach ([['tags' => ['a', 'A']], ['tags' => ['']], ['tags' => [str_repeat('x', 51)]]] as $body) {
            $this->putJson("/api/transactions/{$row->id}/tags", $body)->assertUnprocessable();
        }
        $this->putJson("/api/transactions/{$row->id}/tags")->assertJsonValidationErrors('tags');
        $this->postJson('/api/transactions/tags', ['ids' => [$row->id], 'tags' => []])->assertJsonValidationErrors('tags');

        $this->actingAs($this->registeredUser());
        $this->putJson("/api/transactions/{$row->id}/tags", ['tags' => []])->assertNotFound();
        $this->postJson('/api/transactions/tags', ['ids' => [$row->id], 'tags' => ['x']])->assertNotFound();
        $this->patchJson("/api/tags/{$tag->id}", ['name' => 'x'])->assertNotFound();
        $this->deleteJson("/api/tags/{$tag->id}")->assertNotFound();
        $this->getJson('/api/tags')->assertJsonCount(0, 'data');
    }
}
