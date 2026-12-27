<?php

namespace App\Models;

use App\Enums\AlertType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * What the user changed about one kind of alert. Without a row, AlertType has the starting values.
 */
#[Fillable(['user_id', 'type', 'limit_value', 'is_active'])]
class AlertRule extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => AlertType::class, 'limit_value' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
