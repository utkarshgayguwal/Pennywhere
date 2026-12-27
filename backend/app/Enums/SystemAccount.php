<?php

namespace App\Enums;

/**
 * Ledger accounts the app itself depends on, found by their code. Users can rename them but not remove them.
 */
enum SystemAccount: string
{
    case BankAccounts = '1000';

    /** The heading above the people money is lent to or borrowed from. */
    case People = '1400';
    case OpeningBalances = '3000';
    case UncategorizedIncome = '4999';
    case Uncategorized = '5999';

    /** Where money without a category goes, so that it doesn't mix with the other direction. */
    public static function uncategorized(Direction $direction): self
    {
        return $direction === Direction::Out ? self::Uncategorized : self::UncategorizedIncome;
    }
}
