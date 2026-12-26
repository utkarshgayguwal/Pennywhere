<?php

namespace App\Models;

use App\Enums\DateRange;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'date_range', 'is_default'])]
class Dashboard extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['date_range' => DateRange::class, 'is_default' => 'boolean'];
    }

    /** @return HasMany<DashboardWidget, $this> */
    public function widgets(): HasMany
    {
        return $this->hasMany(DashboardWidget::class)->orderBy('position');
    }
}
