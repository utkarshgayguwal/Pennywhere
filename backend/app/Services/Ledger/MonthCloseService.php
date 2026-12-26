<?php

namespace App\Services\Ledger;

use App\Enums\AuditAction;
use App\Enums\ImportStatus;
use App\Enums\PeriodStatus;
use App\Exceptions\ConflictException;
use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Reconciliation\BankBalanceCheck;
use App\Services\Reports\Period;
use App\Services\Transactions\TransactionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Closing a month makes its ledger entries read-only. It is optional, and only the user can do it or undo it.
 */
class MonthCloseService
{
    public function __construct(
        private readonly BankBalanceCheck $balances,
        private readonly TransactionService $transactions,
        private readonly MonthLock $lock,
    ) {}

    /** @return list<array{month: string, status: string, closed_at: ?string, has_ended: bool}> newest first */
    public function listFor(User $user): array
    {
        $first = $user->journalEntries()->min('entry_date');

        if ($first === null) {
            return [];
        }

        $closed = AccountingPeriod::where('user_id', $user->id)->get()->keyBy(fn (AccountingPeriod $period) => $period->yearMonth());

        return array_map(
            fn (string $month) => $this->summary(Period::month($month), $closed->get($month)),
            array_reverse(Period::until($first)->monthNames()),
        );
    }

    /** @return array<string, mixed> everything to look at before closing the month */
    public function show(User $user, Period $month): array
    {
        $this->ensureHasEntries($user, $month);
        [$from, $to] = $month->dates();

        return [
            ...$this->summary($month, $this->find($user, $month)),
            'accounts' => $this->balances->at($user, $month->to),
            'needs_review' => $this->transactions->countFor($user, ['needs_review' => true, 'from' => $from, 'to' => $to]),
            'waiting_statements' => $user->statementImports()
                ->where('status', ImportStatus::Ready)
                ->whereHas('transactions', fn (Builder $query) => $query->whereBetween('transaction_date', [$from, $to]))
                ->count(),
        ];
    }

    /** @return Collection<int, AuditLog> what happened to the month since it was first closed, newest first */
    public function historyOf(User $user, Period $month): Collection
    {
        return $this->find($user, $month)?->auditLogs()->with('record')->latest('id')->limit(200)->get() ?? new Collection;
    }

    public function close(User $user, Period $month): void
    {
        DB::transaction(function () use ($user, $month): void {
            // Waits for imports that are being added right now, and makes later ones wait.
            User::whereKey($user->id)->lockForUpdate()->first();
            $this->ensureHasEntries($user, $month);

            if (! $month->hasEnded()) {
                throw new ConflictException("{$month->name()} is not over yet, so it can’t be closed.");
            }

            $period = $this->find($user, $month);

            if ($period?->isClosed()) {
                throw new ConflictException("{$month->name()} is already closed.");
            }

            foreach ($this->balances->at($user, $month->to) as $account) {
                if ($account['difference'] !== null && $account['difference'] !== '0.00') {
                    throw new ConflictException("{$account['nickname']} does not agree with the bank yet, so {$month->name()} can’t be closed.");
                }
            }

            $period ??= new AccountingPeriod(['user_id' => $user->id, 'year' => $month->from->year, 'month' => $month->from->month]);
            $period->fill(['status' => PeriodStatus::Closed, 'closed_at' => now()])->save();
            $this->lock->log($period, AuditAction::MonthClosed);
        });
    }

    public function reopen(User $user, Period $month, string $reason): void
    {
        DB::transaction(function () use ($user, $month, $reason): void {
            User::whereKey($user->id)->lockForUpdate()->first();
            $period = $this->find($user, $month);

            if (! $period?->isClosed()) {
                throw new ConflictException("{$month->name()} is not closed.");
            }

            $period->update(['status' => PeriodStatus::Open]);
            $this->lock->log($period, AuditAction::MonthReopened, changes: ['reason' => $reason]);
        });
    }

    private function find(User $user, Period $month): ?AccountingPeriod
    {
        return AccountingPeriod::in($user->id, $month->monthNames())->first();
    }

    /** @return array{month: string, status: string, closed_at: ?string, has_ended: bool} */
    private function summary(Period $month, ?AccountingPeriod $period): array
    {
        return [
            'month' => $month->monthNames()[0],
            // "reopened" is an open month that was closed before.
            'status' => match ($period?->status) {
                null => 'open',
                PeriodStatus::Open => 'reopened',
                PeriodStatus::Closed => 'closed',
            },
            'closed_at' => $period?->isClosed() ? $period->closed_at->toJSON() : null,
            'has_ended' => $month->hasEnded(),
        ];
    }

    /** Months before the first entry, or still to come, are not part of the books. */
    private function ensureHasEntries(User $user, Period $month): void
    {
        abort_unless(in_array($month->monthNames()[0], array_column($this->listFor($user), 'month'), true), 404);
    }
}
