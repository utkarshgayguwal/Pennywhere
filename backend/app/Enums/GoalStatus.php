<?php

namespace App\Enums;

enum GoalStatus: string
{
    case Reached = 'reached';

    /** The date has passed, and it is not reached. */
    case Late = 'late';
    case OnTrack = 'on_track';
    case Behind = 'behind';

    /** There is no date, or nothing to compare with yet. */
    case Open = 'open';
}
