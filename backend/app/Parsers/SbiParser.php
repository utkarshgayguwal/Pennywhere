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

    protected function upiNumber(string $compactNarration): ?string
    {
        return preg_match('~UPI/(?:DR|CR)/(\d{12})(?!\d)~', $compactNarration, $match) ? $match[1] : null;
    }
}
