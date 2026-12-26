<?php

namespace App\Policies;

use App\Models\AccessGrant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AccessGrantPolicy
{
    /**
     * Only the person whose data it is about may answer a request or stop the access.
     */
    public function manage(User $user, AccessGrant $record): Response
    {
        return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /** Only the admin who asked may take a request back. */
    public function withdraw(User $user, AccessGrant $record): Response
    {
        return $record->admin_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
