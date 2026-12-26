<?php

namespace Tests\Unit;

use App\Parsers\Payee;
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
}
