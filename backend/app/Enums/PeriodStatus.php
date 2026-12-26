<?php

namespace App\Enums;

enum PeriodStatus: string
{
    /** Closed before, and opened again to correct something. */
    case Open = 'open';
    case Closed = 'closed';
}
