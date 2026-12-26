<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * The user's own label for payments of any category, such as "Goa trip".
 */
#[Fillable(['user_id', 'name'])]
class Tag extends Model
{
    /** @return BelongsToMany<JournalEntry, $this> */
    public function journalEntries(): BelongsToMany
    {
        return $this->belongsToMany(JournalEntry::class);
    }
}
