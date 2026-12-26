<?php

namespace App\Enums;

enum EntrySource: string
{
    case Import = 'import';
    case OpeningBalance = 'opening_balance';
}
