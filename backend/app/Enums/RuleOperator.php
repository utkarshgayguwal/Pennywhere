<?php

namespace App\Enums;

enum RuleOperator: string
{
    case Contains = 'contains';

    /** For short keywords: "uber" must not match "Kuber Traders". */
    case StartsWord = 'starts_word';
}
