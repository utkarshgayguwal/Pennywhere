<?php

namespace App\Enums;

/**
 * Ledger accounts the app itself depends on, found by their code. Users can rename them but not remove them.
 */
enum SystemAccount: string
{
    case BankAccounts = '1000';
    case OpeningBalances = '3000';
    case UncategorizedIncome = '4999';
    case Uncategorized = '5999';
}
