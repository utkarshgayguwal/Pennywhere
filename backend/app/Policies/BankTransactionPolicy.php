<?php

namespace App\Policies;

use App\Models\BankTransaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BankTransactionPolicy
{
    /**
     * Only the owner may change a transaction, and only once it is in the ledger. Before that it belongs to its import.
     */
    public function manage(User $user, BankTransaction $record): Response
    {
        return $record->user_id === $user->id && $record->journal_entry_id !== null ? Response::allow() : Response::denyAsNotFound();
    }
}
