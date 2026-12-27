<?php

namespace App\Enums;

enum AccountSubtype: string
{
    case Bank = 'bank';
    case Cash = 'cash';
    case Wallet = 'wallet';
    case CreditCard = 'credit_card';
    case Loan = 'loan';
    case Investment = 'investment';

    /** Someone money is lent to or borrowed from. An asset, although it is below zero when the user owes them. */
    case Person = 'person';
}
