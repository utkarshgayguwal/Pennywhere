<?php

namespace App\Parsers;

/**
 * State Bank of India: Value Date, Post Date, Details, an empty reference column, Debit, Credit, Balance.
 */
class SbiParser extends BaseStatementParser
{
    public function bankCode(): string
    {
        return 'SBIN';
    }

    public function shortensUpiIds(): bool
    {
        return true;
    }

    protected function amountHeaders(): AmountHeaders
    {
        return new AmountHeaders(out: 'Debit', in: 'Credit');
    }

    protected function headerWord(): string
    {
        return '~^(value|post|date|details|ref\.?|no\.?|cheque|chq\.?|/|(ref\.?)?(no\.?)?/(cheque|chq\.?)(no\.?)?)$~i';
    }

    protected function dateFormat(): string
    {
        return 'd/m/Y';
    }

    /** UPI/DR/<number>/<short name>/<bank code>/<short UPI ID>/... or ACHDr <mandate code> <company> */
    public function payee(string $narration): ?Payee
    {
        if (preg_match('/\bACHDr\s+\S*\d\S*\s+(\S.*)$/i', $narration, $match) === 1) {
            return Payee::company($match[1]);
        }

        return Payee::fromUpiText($narration);
    }

    protected function upiNumber(string $compactNarration): ?string
    {
        return preg_match('~UPI/(?:DR|CR|REF)/(\d{12})(?!\d)~', $compactNarration, $match) ? $match[1] : null;
    }
}
