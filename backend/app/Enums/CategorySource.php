<?php

namespace App\Enums;

/**
 * What decided the category of a bank transaction.
 */
enum CategorySource: string
{
    case None = 'none';
    case User = 'user';
    case Refund = 'refund';
    case Transfer = 'transfer';

    /** The user's remembered category for this shop or person. */
    case Merchant = 'merchant';

    /** A keyword rule matched. */
    case Rule = 'rule';
}
