<?php

namespace App\Enums;

/** The period a dashboard opens with. */
enum DateRange: string
{
    case Month = 'month';
    case Quarter = 'quarter';
    case HalfYear = 'half_year';
    case Year = 'year';
}
