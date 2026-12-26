<?php

namespace App\Enums;

/**
 * The simple-view name for the ledger accounts a user can pick as a category.
 */
enum CategoryKind: string
{
    case Expense = 'expense';
    case Income = 'income';
    case Investment = 'investment';

    public function type(): AccountType
    {
        return match ($this) {
            self::Expense => AccountType::Expense,
            self::Income => AccountType::Income,
            self::Investment => AccountType::Asset,
        };
    }

    public function subtype(): ?AccountSubtype
    {
        return $this === self::Investment ? AccountSubtype::Investment : null;
    }
}
