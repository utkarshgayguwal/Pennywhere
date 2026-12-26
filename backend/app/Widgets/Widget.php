<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\Reports\Period;

/**
 * One kind of dashboard block. Amounts are sent as strings, already added up.
 */
interface Widget
{
    /** @return array<string, mixed> */
    public function data(User $user, Period $period): array;
}
