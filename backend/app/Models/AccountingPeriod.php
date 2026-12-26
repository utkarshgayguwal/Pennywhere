<?php

namespace App\Models;

use App\Enums\PeriodStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A month that was closed at least once. A month without a row here has always been open.
 */
#[Fillable(['user_id', 'year', 'month', 'status', 'closed_at'])]
class AccountingPeriod extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => PeriodStatus::class, 'closed_at' => 'datetime'];
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $months  such as "2026-11"
     */
    public function scopeIn(Builder $query, int $userId, array $months): void
    {
        $query->where('user_id', $userId)->where(function (Builder $query) use ($months): void {
            foreach ($months as $month) {
                [$year, $number] = explode('-', $month);
                $query->orWhere(fn (Builder $query) => $query->where('year', (int) $year)->where('month', (int) $number));
            }
        });
    }

    public function yearMonth(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }

    public function isClosed(): bool
    {
        return $this->status === PeriodStatus::Closed;
    }
}
