<?php

namespace App\Services\Imports;

class AccountNumberMasker
{
    /**
     * Hides anything that can be an account number (9 to 18 digits) except its last four digits.
     * The payment's own UPI number, UPI IDs such as 9000000000@bank, and references that start
     * with a letter stay readable.
     */
    public function mask(string $narration, ?string $upiNumber): string
    {
        return preg_replace_callback(
            '/(?<![A-Za-z\d])\d{9,18}(?![\d@])/',
            fn (array $match) => $match[0] === $upiNumber ? $match[0] : 'XXXX'.substr($match[0], -4),
            $narration,
        );
    }
}
