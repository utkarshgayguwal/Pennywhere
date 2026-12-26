<?php

namespace App\Parsers;

/**
 * Airtel Payments Bank: Date, Particulars, Transaction ID, Debit, Credit, Balance.
 */
class AirtelParser extends BaseStatementParser
{
    protected function amountHeaders(): AmountHeaders
    {
        return new AmountHeaders(out: 'Debit', in: 'Credit', reference: 'Transaction');
    }

    protected function headerWord(): string
    {
        return '~^(date|particulars|transaction|id|debit|credit|balance|\(?(inr|rs\.?|₹)\)?)$~iu';
    }

    protected function dateFormat(): string
    {
        return 'd-m-Y';
    }

    protected function upiNumber(string $compactNarration): ?string
    {
        return preg_match('~RRN:?(\d{12})(?!\d)~', $compactNarration, $match) ? $match[1] : null;
    }
}
