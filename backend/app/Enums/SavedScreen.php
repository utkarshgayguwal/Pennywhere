<?php

namespace App\Enums;

/** The screens whose filters can be saved under a name. */
enum SavedScreen: string
{
    case Transactions = 'transactions';
    case MoneyFlow = 'money_flow';
    case Categories = 'categories';

    /** @return list<string> the filters it has. They are only kept, and checked again whenever the screen asks for its data. */
    public function filters(): array
    {
        return match ($this) {
            self::Transactions => [
                // Dates that move along, such as this month, instead of "from" and "to".
                'range',
                'search', 'from', 'to', 'account_id', 'category_id', 'merchant_id', 'tag_id', 'kind', 'by_hand', 'transfers', 'needs_review',
                'direction', 'min_amount', 'max_amount', 'sort',
            ],
            self::MoneyFlow => ['range', 'from', 'to'],
            self::Categories => ['range', 'from', 'to', 'kind'],
        };
    }
}
