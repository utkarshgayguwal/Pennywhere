<?php

namespace App\Enums;

/**
 * Which way money moved, seen from the bank account.
 */
enum Direction: string
{
    case Out = 'out';
    case In = 'in';

    public function opposite(): self
    {
        return $this === self::Out ? self::In : self::Out;
    }
}
