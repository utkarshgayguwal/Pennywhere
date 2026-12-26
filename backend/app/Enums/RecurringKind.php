<?php

namespace App\Enums;

use App\Models\LedgerAccount;

enum RecurringKind: string
{
    case Investment = 'investment';
    case Emi = 'emi';
    case Subscription = 'subscription';
    case Recharge = 'recharge';
    case Bill = 'bill';
    case Other = 'other';

    /** A guess from the category. The user can change it. */
    public static function guess(LedgerAccount $category): self
    {
        return match (true) {
            $category->subtype === AccountSubtype::Investment => self::Investment,
            $category->subtype === AccountSubtype::Loan, $category->code === '5800' => self::Emi,
            $category->code === '5350' => self::Subscription,
            in_array($category->code, ['5300', '5310', '5320'], true) => self::Recharge,
            in_array($category->code, ['5110', '5120', '5130', '5750'], true) => self::Bill,
            default => self::Other,
        };
    }
}
