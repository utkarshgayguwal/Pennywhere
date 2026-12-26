<?php

namespace App\Policies;

use App\Models\GoalSaving;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GoalSavingPolicy
{
    /**
     * Only the owner may change a record. Others are told it does not exist.
     */
    public function manage(User $user, GoalSaving $record): Response
    {
        return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
