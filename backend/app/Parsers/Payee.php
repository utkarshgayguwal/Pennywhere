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

    /**
     * @param  string  $key  the same for every payment to this payee
     * @param  string|null  $upiId  as the bank printed it, which can be only the start of it
     * @param  string|null  $bankCode  the first four letters of the IFSC of the payee's bank
     */
    private function __construct(
        public string $name,
        public string $key,
        public MerchantKind $kind,
        public ?string $upiId = null,
        public ?string $bankCode = null,
    ) {}

    public static function upi(string $upiId, ?string $name = null, ?string $bankCode = null): self
    {
        $id = strtolower($upiId);
        $kind = preg_match(self::SHOP, $id) === 1 ? MerchantKind::Shop : MerchantKind::Person;
        $sameOwner = self::sameOwner($id);
        $key = $sameOwner ?? ($name === null ? $id : strtolower(preg_replace('/\s+/', '', $name)).'|'.$id);

        return new self($name ?? $id, $key, $kind, $id, $bankCode);
    }

    /** Reads text where the name is the fourth part and the UPI ID the sixth, such as UPI/DR/<number>/<name>/<bank>/<UPI ID>. */
    public static function fromUpiText(string $narration): ?self
    {
        $parts = explode('/', strstr($narration, 'UPI/') ?: '');

        if (count($parts) < 6 || trim($parts[3]) === '') {
            return null;
        }

        return self::upi(str_replace(' ', '', $parts[5]), trim($parts[3]), strtoupper(str_replace(' ', '', $parts[4])));
    }

    /** A company that takes money automatically, such as for a SIP, an EMI or insurance. */
    public static function company(string $name): self
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return new self($name, 'company|'.strtolower(str_replace(' ', '', $name)), MerchantKind::Shop);
    }

    /**
     * What a person's different UPI IDs have in common: their phone number, or the email name that
     * Google Pay puts in all of their @ok... IDs, with "-1", "-2" and so on behind it.
     */
    private static function sameOwner(string $id): ?string
    {
        return match (1) {
            preg_match('/^(?:91)?([6-9]\d{9})(?:-\d+)?@/', $id, $match) => $match[1],
            preg_match('/^(.+?)(?:-\d+)?@ok(?:axis|sbi|icici|hdfcbank)$/', $id, $match) => $match[1].'@ok',
            default => null,
        };
    }
}
