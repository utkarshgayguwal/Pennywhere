<?php

namespace App\Policies;

use App\Enums\EntrySource;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class JournalEntryPolicy
{
    /**
     * Only the owner may change an entry, and only one that was added by hand. The others follow the bank.
     */
    public function manage(User $user, JournalEntry $record): Response
    {
        return $record->user_id === $user->id && $record->source === EntrySource::Manual ? Response::allow() : Response::denyAsNotFound();
    }
}
