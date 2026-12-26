<?php

namespace App\Enums;

enum EntrySource: string
{
    case Import = 'import';

    /** Added by hand. */
    case Manual = 'manual';
    case OpeningBalance = 'opening_balance';
}
