<?php

namespace App\Policies;

use App\Models\PlannedAmount;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PlannedAmountPolicy
{
    /**
     * Only the owner may change a record. Others are told it does not exist.
     */
    public function manage(User $user, PlannedAmount $record): Response
    {
        return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
