<?php

namespace Tests\Feature\Accounts;

use App\Enums\CategorySource;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalLine;
use App\Models\UpiId;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class UpiIdTest extends TestCase
{
    use ImportsStatements;

    /** SBI prints ten characters of "asha.sample@indus" and the code of the bank. */
    private const array SENT = ['10/04/2026', '10/04/2026', 'WDL TFR UPI/DR/400000000001/ASHA/INDB/asha.sampl/UPI', '500.00', null, '1,500.00'];

    private User $user;

    private BankAccount $sbi;

    private BankAccount $indusInd;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->sbi = $this->sbiAccount($this->user);
        $this->indusInd = $this->indusIndAccount($this->user);
        $this->actingAs($this->user);
    }

    private function indusIndAccount(User $user): BankAccount
    {
        return BankAccount::factory()->for($user)->create(['bank_id' => Bank::where('parser_key', 'indusind')->sole()->id]);
    }

    private function save(string $upiId, ?BankAccount $account = null): TestResponse
    {
        return $this->postJson('/api/bank-accounts/'.($account ?? $this->indusInd)->id.'/upi-ids', ['upi_id' => $upiId]);
    }

    /** @param array{string, string, string, ?string, ?string, string} ...$rows */
    private function confirmed(BankAccount $account, array ...$rows): void
    {
        $this->postJson("/api/imports/{$this->import($account, $rows)->id}/confirm")->assertOk();
    }

    private function balance(BankAccount $account): string
    {
        return (string) BigDecimal::of(JournalLine::where('ledger_account_id', $account->ledger_account_id)->toBase()->selectRaw('SUM(debit - credit) AS balance')->value('balance') ?? '0')->toScale(2);
    }

    private function source(): CategorySource
    {
        return BankTransaction::latest('id')->firstOrFail()->category_source;
    }

    public function test_it_is_saved_encrypted_and_only_once(): void
    {
        $this->save(' Asha.Sample@Indus ')->assertCreated()->assertJsonPath('data.upi_ids.0.upi_id', 'asha.sample@indus')->assertJsonPath('data.earlier_payments', 0);

        $row = (array) DB::table('upi_ids')->sole();
        $this->assertStringNotContainsString('asha', implode('|', $row));
        $this->save('ASHA.SAMPLE@indus', $this->sbi)->assertUnprocessable()->assertJsonPath('errors.upi_id.0', "This UPI ID is already saved for {$this->indusInd->nickname}.");

        foreach (['', 'asha', '@bank', 'asha@', 'a b@@c', '9000000000'] as $wrong) {
            $this->save($wrong)->assertUnprocessable();
        }

        // Someone else can save the same one, because it proves nothing here.
        $other = $this->registeredUser();
        $this->actingAs($other);
        $this->save('asha.sample@indus', $this->sbiAccount($other))->assertCreated();
    }

    public function test_only_the_owner_can_see_or_change_them(): void
    {
        $this->save('asha.sample@indus');
        $id = UpiId::sole()->id;
        $this->deleteJson("/api/bank-accounts/{$this->sbi->id}/upi-ids/{$id}")->assertNotFound();

        $this->actingAs($this->registeredUser());
        $this->getJson("/api/bank-accounts/{$this->indusInd->id}/upi-ids")->assertNotFound();
        $this->save('other@bank')->assertNotFound();
        $this->postJson("/api/bank-accounts/{$this->indusInd->id}/upi-ids/earlier")->assertNotFound();
        $this->deleteJson("/api/bank-accounts/{$this->indusInd->id}/upi-ids/{$id}")->assertNotFound();
        $this->assertSame(1, UpiId::count());
    }

    public function test_a_payment_to_it_is_a_transfer_before_the_other_statement_comes(): void
    {
        $this->save('asha.sample@indus');
        $import = $this->import($this->sbi, [self::SENT]);
        $this->getJson("/api/imports/{$import->id}/transactions")
            ->assertJsonPath('data.0.category_source', 'transfer')
            ->assertJsonPath('data.0.category.id', $this->indusInd->ledger_account_id);
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $this->getJson('/api/transactions')->assertJsonPath('data.0.is_transfer', true)->assertJsonPath('data.0.is_matched', false);
        $this->assertSame(['1500.00', '500.00'], [$this->balance($this->sbi), $this->balance($this->indusInd)]);
    }

    public function test_the_row_of_the_other_bank_joins_it_later(): void
    {
        $second = $this->sbiAccount($this->user);
        $this->save('asha.sample@oksbi', $second);
        $this->confirmed($this->sbi, ['10/04/2026', '10/04/2026', 'WDL TFR UPI/DR/400000000001/ASHA/SBIN/asha.sampl/UPI', '500.00', null, '1,500.00']);
        $this->confirmed($second, ['10/04/2026', '10/04/2026', 'DEP TFR UPI/CR/400000000001/ASHA/SBIN/someone/UPI', null, '500.00', '800.00']);

        $this->assertSame(1, BankTransaction::distinct()->count('journal_entry_id'));
        $this->assertSame(['1500.00', '800.00'], [$this->balance($this->sbi), $this->balance($second)]);
    }

    public function test_a_cut_id_needs_the_right_bank_and_enough_letters(): void
    {
        $this->save('asha.sample@indus');

        // The same start at another bank, a short start, and someone else.
        foreach (['HDFC/asha.sampl', 'INDB/asha.sa', 'INDB/asha.samir'] as $i => $payee) {
            $import = $this->import($this->sbi, [['10/04/2026', '10/04/2026', "WDL TFR UPI/DR/40000000000{$i}/ASHA/{$payee}/UPI", '500.00', null, '1,500.00']]);
            $this->assertSame(CategorySource::None, $this->source(), $payee);
            $this->deleteJson("/api/imports/{$import->id}")->assertNoContent();
        }
    }

    public function test_it_does_not_guess_between_two_accounts_or_choose_the_same_one(): void
    {
        $this->save('9000000001@indus');
        $this->save('9000000001@upi', $this->indusIndAccount($this->user));
        $this->save('asha.sample@oksbi', $this->sbi);

        foreach (['INDB/9000000001', 'SBIN/asha.sampl'] as $i => $payee) {
            $import = $this->import($this->sbi, [['10/04/2026', '10/04/2026', "WDL TFR UPI/DR/40000000000{$i}/ASHA/{$payee}/UPI", '500.00', null, '1,500.00']]);
            $this->assertSame(CategorySource::None, $this->source(), $payee);
            $this->deleteJson("/api/imports/{$import->id}")->assertNoContent();
        }
    }

    public function test_a_waiting_statement_follows_a_change(): void
    {
        $this->import($this->sbi, [self::SENT]);
        $this->assertSame(CategorySource::None, $this->source());

        $this->save('asha.sample@indus');
        $this->assertSame(CategorySource::Transfer, $this->source());

        $this->deleteJson("/api/bank-accounts/{$this->indusInd->id}/upi-ids/".UpiId::sole()->id)->assertNoContent();
        $this->assertSame(CategorySource::None, $this->source());
    }

    public function test_the_users_own_choice_in_the_preview_stays(): void
    {
        $this->save('asha.sample@indus');
        $import = $this->import($this->sbi, [self::SENT]);
        $food = $this->user->ledgerAccounts()->where('name', 'Food')->sole();
        $this->patchJson("/api/imports/{$import->id}/transactions/".BankTransaction::sole()->id, ['category_id' => $food->id])->assertOk();
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $this->getJson('/api/transactions')->assertJsonPath('data.0.is_transfer', false)->assertJsonPath('data.0.category.id', $food->id);
    }

    public function test_earlier_payments_change_only_when_asked(): void
    {
        $this->confirmed(
            $this->sbi,
            self::SENT,
            ['11/04/2026', '11/04/2026', self::LUNCH, '100.00', null, '1,400.00'],
            // This one came back, so it never reached the other account.
            ['12/04/2026', '12/04/2026', 'WDL TFR UPI/DR/400000000005/ASHA/INDB/asha.sampl/UPI', '200.00', null, '1,200.00'],
            ['12/04/2026', '12/04/2026', 'DEP TFR UPI/CR/400000000005/ASHA/INDB/asha.sampl/UPI', null, '200.00', '1,400.00'],
        );
        $this->save('asha.sample@indus')->assertJsonPath('data.earlier_payments', 1);
        $this->assertSame('0.00', $this->balance($this->indusInd));

        $this->postJson("/api/bank-accounts/{$this->indusInd->id}/upi-ids/earlier")->assertOk()->assertJsonPath('data.marked', 1);

        $this->assertSame(['1400.00', '500.00'], [$this->balance($this->sbi), $this->balance($this->indusInd)]);
        $this->getJson("/api/bank-accounts/{$this->indusInd->id}/upi-ids")->assertJsonPath('data.earlier_payments', 0);
        $this->getJson('/api/transactions?transfers=1')->assertJsonCount(1, 'data');
    }
}
