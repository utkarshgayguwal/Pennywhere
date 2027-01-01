<?php

namespace App\Parsers;

/**
 * IndusInd Bank, newest row first: Date, Particulars, Chq No/Ref No, Withdrawal, Deposit, Balance.
 */
class IndusIndParser extends BaseStatementParser
{
    public function bankCode(): string
    {
        return 'INDB';
    }

    protected function amountHeaders(): AmountHeaders
    {
        return new AmountHeaders(out: 'Withdrawal', in: 'Deposit', reference: 'Chq');
    }

    protected function headerWord(): string
    {
        return '~^(date|particulars|chq\.?|no\.?|ref\.?|no\.?/ref\.?|withdrawal|deposit|balance|\(?(inr|rs\.?|₹)\)?)$~iu';
    }

    protected function dateFormat(): string
    {
        return 'd M Y';
    }

    protected function emptyAmount(): string
    {
        return '0.00';
    }

    protected function newestFirst(): bool
    {
        return true;
    }

    protected function breaksAnywhere(): bool
    {
        return true;
    }

    /** A UPI payment ends with the UPI ID of the other side. */
    protected function isComplete(string $compactNarration): bool
    {
        return preg_match('~^UPI/\d+/(DR|CR)/~i', $compactNarration) !== 1
            || preg_match('~^UPI/\d{12}/(DR|CR)/.*/[^/]+@[a-z0-9.]+$~i', $compactNarration) === 1;
    }

    /** UPI/<number>/DR/<short name>/<bank code>/<UPI ID> */
    public function payee(string $narration): ?Payee
    {
        return Payee::fromUpiText($narration);
    }

    /** A reversed payment, "UPI CreditAdj - <number>", carries the number of the payment it gives back. */
    protected function upiNumber(string $compactNarration): ?string
    {
        return preg_match('~UPI(?:/|CreditAdj-)(\d{12})(?!\d)~i', $compactNarration, $match) ? $match[1] : null;
    }

    /** The number is in a summary table. The other headings can come between it and its own. */
    protected function accountNumberPattern(): string
    {
        return '/Account\s+No\.?\s(?:[^\d*]*\s)?([\dX*]{5,14}\d{4})\b/i';
    }
}
