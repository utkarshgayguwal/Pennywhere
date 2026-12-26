<?php

namespace App\Policies;

use App\Models\BankTransaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BankTransactionPolicy
{
    /**
     * Only the owner may see or change a record. Others are told it does not exist.
     */
    public function manage(User $user, BankTransaction $record): Response
    {
        return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
