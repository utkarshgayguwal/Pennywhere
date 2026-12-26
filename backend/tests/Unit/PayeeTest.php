<?php

namespace Tests\Unit;

use App\Enums\MerchantKind;
use App\Parsers\Payee;
use App\Parsers\SbiParser;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class PayeeTest extends TestCase
{
    #[TestWith(['9000000000@ybl', '9000000000@axl', true])]
    #[TestWith(['9000000000@ybl', '919000000000@upi', true])]
    #[TestWith(['asha.sample@okaxis', 'asha.sample-4@okhdfcbank', true])]
    #[TestWith(['9000000000@ybl', '9000000001@ybl', false])]
    #[TestWith(['asha.sample@okaxis', 'asha.sample@ybl', false])]
    #[TestWith(['paytmqr1@ptys', 'paytmqr2@ptys', false])]
    public function test_which_upi_ids_belong_to_one_payee(string $first, string $second, bool $same): void
    {
        $this->assertSame($same, Payee::upi($first)->key === Payee::upi($second)->key);
    }

    public function test_an_automatic_debit_names_the_company_whatever_the_mandate_code(): void
    {
        $sip = (new SbiParser)->payee('DEBIT ACHDr TEST00000000000001 SAMPLE FUNDS LTD');
        $masked = (new SbiParser)->payee('DEBIT ACHDr TESTXXXX0002 SAMPLE  FUNDS LTD');

        $this->assertSame('SAMPLE FUNDS LTD', $sip->name);
        $this->assertSame(MerchantKind::Shop, $sip->kind);
        $this->assertSame($sip->key, $masked->key);
        $this->assertNull((new SbiParser)->payee('DEBIT CARD ANNUAL FEE'));
    }
}
