<?php

namespace App\Parsers;

/**
 * Airtel Payments Bank: Date, Particulars, Transaction ID, Debit, Credit, Balance.
 */
class AirtelParser extends BaseStatementParser
{
    public function bankCode(): string
    {
        return 'AIRP';
    }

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

    protected function cutsWords(): bool
    {
        return true;
    }

    /** A UPI payment always ends with its 12-digit RRN. */
    protected function isComplete(string $compactNarration): bool
    {
        return ! str_contains($compactNarration, 'VIAUPI') || preg_match('~@[a-z0-9.]+(AGAINST|FROM)RRN\d{12}$~i', $compactNarration) === 1;
    }

    public function payee(string $narration): ?Payee
    {
        $found = preg_match('~VPA(.+?@[a-z0-9.]+?)(?:AGAINST|FROM)RRN~i', str_replace(' ', '', $narration), $match);

        return $found ? Payee::upi($match[1]) : null;
    }

    protected function upiNumber(string $compactNarration): ?string
    {
        return preg_match('~RRN:?(\d{12})(?!\d)~', $compactNarration, $match) ? $match[1] : null;
    }
}
