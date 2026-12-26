<?php

namespace App\Parsers;

use App\Enums\MerchantKind;

/**
 * Who was on the other side of a payment, as far as the bank says.
 */
final readonly class Payee
{
    /** Text that payment companies put in the UPI IDs of shops. */
    private const string SHOP = '/^(paytmqr|paytm[.-]|bharatpe|gpay-|q\d{6,}@|vyapar|pinelabs|mswipe|eazypay|ezetap)|razorpay|\.?rzp|cashfree|\.cfp@|payu|billdesk|ccavenue|juspay|phonepemerchant/';

    /** @param string $key The same for every payment to this payee. */
    private function __construct(public string $name, public string $key, public MerchantKind $kind) {}

    public static function upi(string $upiId, ?string $name = null): self
    {
        $id = strtolower($upiId);
        $kind = preg_match(self::SHOP, $id) === 1 ? MerchantKind::Shop : MerchantKind::Person;
        $key = $name === null ? $id : strtolower(preg_replace('/\s+/', '', $name)).'|'.$id;

        return new self($name ?? $id, $key, $kind);
    }
}
