<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';
    case Confirmed = 'confirmed';
}
