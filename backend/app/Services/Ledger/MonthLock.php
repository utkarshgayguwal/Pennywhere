<?php

namespace App\Services\Ledger;

use App\Enums\AuditAction;
use App\Enums\PeriodStatus;
use App\Exceptions\ConflictException;
use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Services\Reports\Period;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Keeps closed months unchanged. Everything that adds, changes or removes a ledger entry asks here first,
 * inside the same database transaction.
 */
class MonthLock
{
    /**
     * @param  iterable<string|DateTimeInterface>  $dates  of the entries that are about to change
     *
     * @throws ConflictException when any of them is in a closed month
     */
    public function ensureOpen(int $userId, iterable $dates): void
    {
        $months = $this->months($dates);

        if ($months === []) {
            return;
        }

        // The lock makes someone who closes the month at this very moment wait until the change is saved.
        $closed = AccountingPeriod::in($userId, $months)->orderBy('year')->orderBy('month')->sharedLock()->get()
            ->where('status', PeriodStatus::Closed)
            ->map(fn (AccountingPeriod $period) => Period::month($period->yearMonth())->name());

        if ($closed->isNotEmpty()) {
            throw new ConflictException($closed->join(', ', ' and ').($closed->count() === 1 ? ' is' : ' are')
                .' closed, so nothing in it can change. Reopen it on the Month close screen first.');
        }
    }

    /**
     * Notes a change for each of the months that was closed before, so that the user can see what is different since.
     *
     * @param  iterable<string|DateTimeInterface>  $dates
     * @param  array<string, mixed>  $changes
     */
    public function record(int $userId, iterable $dates, AuditAction $action, ?Model $record, array $changes = []): void
    {
        $months = $this->months($dates);

        foreach ($months === [] ? [] : AccountingPeriod::in($userId, $months)->get() as $period) {
            $this->log($period, $action, $record, $changes);
        }
    }

    /** @param array<string, mixed> $changes */
    public function log(AccountingPeriod $period, AuditAction $action, ?Model $record = null, array $changes = []): void
    {
        AuditLog::create([
            'user_id' => $period->user_id,
            'actor_id' => Auth::id(),
            'accounting_period_id' => $period->id,
            'action' => $action,
            'record_type' => $record?->getMorphClass(),
            'record_id' => $record?->getKey(),
            'changes' => $changes,
        ]);
    }

    /**
     * @param  iterable<string|DateTimeInterface>  $dates
     * @return list<string>
     */
    private function months(iterable $dates): array
    {
        $months = [];

        foreach ($dates as $date) {
            $months[$date instanceof DateTimeInterface ? $date->format('Y-m') : substr($date, 0, 7)] = true;
        }

        return array_keys($months);
    }
}
