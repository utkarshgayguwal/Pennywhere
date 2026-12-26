<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An amount that the user set aside for a goal, or took out of it. The money itself stays in its account.
 */
#[Fillable(['user_id', 'goal_id', 'saved_on', 'amount'])]
class GoalSaving extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['saved_on' => 'date:Y-m-d', 'amount' => 'decimal:2'];
    }

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
