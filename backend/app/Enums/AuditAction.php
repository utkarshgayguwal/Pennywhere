<?php

namespace App\Enums;

enum AuditAction: string
{
    case MonthClosed = 'month_closed';
    case MonthReopened = 'month_reopened';
    case CategoryChanged = 'category_changed';
    case CategoriesMerged = 'categories_merged';
    case StatementAdded = 'statement_added';
    case OpeningBalanceChanged = 'opening_balance_changed';
}
