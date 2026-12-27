<?php

namespace App\Enums;

enum AuditAction: string
{
    case MonthClosed = 'month_closed';
    case MonthReopened = 'month_reopened';
    case CategoryChanged = 'category_changed';
    case PaymentSplit = 'payment_split';
    case CategoriesMerged = 'categories_merged';
    case StatementAdded = 'statement_added';
    case EntryAdded = 'entry_added';
    case EntryChanged = 'entry_changed';
    case EntryRemoved = 'entry_removed';
    case EntryMatched = 'entry_matched';
    case EntryUnmatched = 'entry_unmatched';
    case OpeningBalanceChanged = 'opening_balance_changed';

    /** An admin looked at money data that the user allowed. Belongs to no month. */
    case AccessUsed = 'access_used';

    /** An admin kept the user out, or let them in again. */
    case UserSuspended = 'user_suspended';
    case UserRestored = 'user_restored';
}
