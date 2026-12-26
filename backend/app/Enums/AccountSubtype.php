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
}
