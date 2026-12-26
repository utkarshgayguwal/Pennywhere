<?php

namespace App\Parsers;

/**
 * State Bank of India: Value Date, Post Date, Details, an empty reference column, Debit, Credit, Balance.
 */
class SbiParser extends BaseStatementParser
{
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

        $parts = explode('/', strstr($narration, 'UPI/') ?: '');

        if (count($parts) < 6 || trim($parts[3]) === '') {
            return null;
        }

        return Payee::upi(str_replace(' ', '', $parts[5]), trim($parts[3]));
    }

    protected function upiNumber(string $compactNarration): ?string
    {
        return preg_match('~UPI/(?:DR|CR|REF)/(\d{12})(?!\d)~', $compactNarration, $match) ? $match[1] : null;
    }
}
