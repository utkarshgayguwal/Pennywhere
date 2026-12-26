<?php

namespace Tests\Unit;

use App\Services\Imports\AccountNumberMasker;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class AccountNumberMaskerTest extends TestCase
{
    #[TestWith(['000000012345:Int.Pd:01-01-2026 to 31-03-2026', 'XXXX2345:Int.Pd:01-01-2026 to 31-03-2026'])]
    #[TestWith(['UPI/DR/400000000001/CAFE/UPI 0099999999999 AT 01234', 'UPI/DR/400000000001/CAFE/UPI XXXX9999 AT 01234'])]
    #[TestWith(['TO VPA 9000000000@okbank', 'TO VPA 9000000000@okbank'])]
    #[TestWith(['NEFT*ABCD0001234*N400000000002*EMPLOYER', 'NEFT*ABCD0001234*N400000000002*EMPLOYER'])]
    public function test_it_hides_account_numbers_only(string $narration, string $expected): void
    {
        $this->assertSame($expected, (new AccountNumberMasker)->mask($narration, '400000000001'));
    }
}
