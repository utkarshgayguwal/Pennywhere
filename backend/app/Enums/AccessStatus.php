<?php

namespace App\Enums;

enum AccessStatus: string
{
    case Waiting = 'waiting';
    case Active = 'active';
    case Declined = 'declined';
    case Stopped = 'stopped';
    case Expired = 'expired';
}
