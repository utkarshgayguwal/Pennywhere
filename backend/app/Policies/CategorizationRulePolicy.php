<?php

namespace App\Policies;

use App\Models\CategorizationRule;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CategorizationRulePolicy
{
    /**
     * Only the owner may change a record. Others are told it does not exist.
     */
    public function manage(User $user, CategorizationRule $record): Response
    {
        return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
