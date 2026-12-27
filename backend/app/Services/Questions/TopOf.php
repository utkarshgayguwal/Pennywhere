<?php

namespace App\Services\Questions;

enum TopOf: string
{
    case Categories = 'categories';

    /** Shops and people in one list. The app only guesses which of the two a UPI ID is, so a list of shops could miss some. */
    case Payees = 'payees';
}
