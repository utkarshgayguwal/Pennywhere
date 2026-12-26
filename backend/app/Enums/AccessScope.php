<?php

namespace App\Enums;

/**
 * How much of a user's money data an admin may see.
 */
enum AccessScope: string
{
    case Totals = 'totals';

    /** The totals too. */
    case Transactions = 'transactions';

    public function covers(self $wanted): bool
    {
        return $this === self::Transactions || $wanted === self::Totals;
    }
}
