<?php

namespace Tests\Feature\Imports;

use App\Enums\CategorySource;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\StatementImport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\ImportsStatements;
use Tests\Support\StatementPdf;
use Tests\TestCase;

class ImportIndusIndTest extends TestCase
{
    use ImportsStatements;

    private function account(User $user, ?string $number = '100000000001'): BankAccount
    {
        return BankAccount::factory()->for($user)->create([
            'bank_id' => Bank::where('parser_key', 'indusind')->sole()->id,
            'account_number' => $number,
        ]);
    }

    /** @return list<array{string, string, string, string, string, string}> newest first */
    private function rows(): array
    {
        return [
            ['09 Apr 2026', 'UPI/400000000003/CR/ASHA/SBIN/asha.sample@sbi', 'S10000004', '0.00', '1,500.00', '2,401.00'],
            ['08 Apr 2026', 'UPI CreditAdj - 400000000001', 'S10000003', '0.00', '100.00', '901.00'],
            ['07 Apr 2026', '100000000001:Int.Pd:01-01-2026 to 31-03-2026', 'S10000002', '0.00', '1.00', '801.00'],
            ['06 Apr 2026', 'UPI/400000000001/DR/SAMPLE CAFE/TEST/samplecafe@upi', 'S10000001', '100.00', '0.00', '800.00'],
        ];
    }

    #[TestWith([15])]
    #[TestWith([1])]
    #[TestWith([3])]
    public function test_a_statement_goes_from_pdf_to_ledger(int $rowsPerPage): void
    {
        $account = $this->account($this->registeredUser());
        $this->upload($account, StatementPdf::indusind($this->rows(), rowsPerPage: $rowsPerPage))->assertAccepted();

        $import = StatementImport::sole();
        [$cafe, $interest, $reversal, $received] = $import->transactions()->with('merchant')->orderBy('id')->get()->all();

        $this->assertSame([[], '900.00', '2401.00'], [$import->balance_breaks, $import->opening_balance, $import->closing_balance]);
        $this->assertSame('XXXX0001:Int.Pd:01-01-2026 to 31-03-2026', $interest->narration);
        $this->assertSame(['S10000001', '400000000001'], [$cafe->reference, $cafe->upi_number]);
        $this->assertSame('ASHA', $received->merchant->name);
        $this->assertSame(CategorySource::Refund, $reversal->category_source);

        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();
        // The payment and its reversal cancel each other in the same category.
        $this->assertSame('0.00', (string) JournalLine::where('ledger_account_id', $cafe->ledger_account_id)->sum(DB::raw('debit - credit')));
    }

    public function test_a_payment_between_sbi_and_indusind_is_one_transfer(): void
    {
        $user = $this->registeredUser();
        $sbi = $this->sbiAccount($user);
        $sent = $this->import($sbi, [['09/04/2026', '09/04/2026', 'WDL TFR UPI/DR/400000000003/ASHA/INDB/asha/UPI', '1,500.00', null, '500.00']]);
        $this->postJson("/api/imports/{$sent->id}/confirm")->assertOk();

        $indusind = $this->account($user);
        $this->upload($indusind, StatementPdf::indusind($this->rows()))->assertAccepted();
        $import = StatementImport::where('bank_account_id', $indusind->id)->sole();
        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $received = $indusind->transactions()->where('upi_number', '400000000003')->sole();
        $this->assertSame($sbi->transactions()->sole()->journal_entry_id, $received->journal_entry_id);
        $this->assertSame(CategorySource::Transfer, $received->category_source);
        $this->assertTrue(LedgerAccount::find($received->ledger_account_id)->is($sbi->ledgerAccount));
    }

    public function test_a_statement_of_another_account_is_refused(): void
    {
        $this->upload($this->account($this->registeredUser(), '100000000009'), StatementPdf::indusind($this->rows()))->assertAccepted();

        $this->assertStringContainsString('ending in 0001, not 0009', StatementImport::sole()->error_message);
    }
}
