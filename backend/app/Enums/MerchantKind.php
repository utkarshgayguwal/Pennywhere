<?php

namespace App\Enums;

enum MerchantKind: string
{
    /** One category fits every payment, so the app remembers it by itself. */
    case Shop = 'shop';

    /** The same friend can receive rent and a dinner share, so the app asks before remembering. */
    case Person = 'person';
}
