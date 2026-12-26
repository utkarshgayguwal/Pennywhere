<?php

namespace App\Enums;

/** How much of a row a dashboard block takes: a third, half or all of it. */
enum WidgetSize: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';
}
