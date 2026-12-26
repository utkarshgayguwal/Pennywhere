<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TagPolicy
{
    /**
     * Only the owner may change a record. Others are told it does not exist.
     */
    public function manage(User $user, Tag $record): Response
    {
        return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
