<?php

namespace App\Widgets;

use App\Models\User;
use App\Services\Reports\Period;

/** A box to type a question in. It holds no numbers of its own: the answer opens on the transactions screen. */
class AskWidget implements Widget
{
    public function data(User $user, Period $period): array
    {
        return [];
    }
}
