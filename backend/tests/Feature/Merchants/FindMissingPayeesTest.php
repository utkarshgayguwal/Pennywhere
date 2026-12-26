<?php

namespace Tests\Feature\Merchants;

use App\Models\BankTransaction;
use Tests\Support\ImportsStatements;
use Tests\TestCase;

class FindMissingPayeesTest extends TestCase
{
    use ImportsStatements;

    public function test_it_names_older_rows_and_changes_nothing_else(): void
    {
        $this->import($this->sbiAccount($this->registeredUser()), [
            ['01/04/2026', '01/04/2026', 'DEBIT ACHDr TEST00000000000001 SAMPLE FUNDS', '500.00', null, '9,500.00'],
            ['02/04/2026', '02/04/2026', 'ATM CASH 1234', '100.00', null, '9,400.00'],
        ]);
        BankTransaction::query()->update(['merchant_id' => null]);

        $this->artisan('app:find-payees')->assertSuccessful();

        [$sip, $cash] = BankTransaction::with('merchant')->orderBy('id')->get()->all();
        $this->assertSame('SAMPLE FUNDS', $sip->merchant->name);
        $this->assertNull($cash->merchant);
    }
}
