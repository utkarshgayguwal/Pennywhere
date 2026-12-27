<?php

namespace App\Models;

use App\Enums\Direction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Money that the user expects to come or go, and that the past can't show, such as a bonus. Only the forecast uses it.
 */
#[Fillable(['user_id', 'name', 'direction', 'amount', 'month', 'is_monthly'])]
class PlannedAmount extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['direction' => Direction::class, 'amount' => 'decimal:2', 'month' => 'date:Y-m-d', 'is_monthly' => 'boolean'];
    }
}
