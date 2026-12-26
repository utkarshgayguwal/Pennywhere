<?php

namespace App\Models;

use App\Enums\WidgetSize;
use App\Enums\WidgetType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One block on a dashboard: what it shows, its place and its size.
 */
#[Fillable(['user_id', 'type', 'position', 'size'])]
class DashboardWidget extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => WidgetType::class, 'size' => WidgetSize::class];
    }
}
