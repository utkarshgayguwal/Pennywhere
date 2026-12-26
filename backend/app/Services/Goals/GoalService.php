<?php

namespace App\Services\Goals;

use App\Enums\GoalStatus;
use App\Exceptions\ConflictException;
use App\Models\Goal;
use App\Models\GoalSaving;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\NetWorth\NetWorthService;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * What the user saves for, how far they are, and whether they get there in time. A goal either counts everything in its
 * account that no other goal has, or only the amounts the user set aside for it. So several can share one account.
 */
class GoalService
{
    /** How far back the usual saving in a month is taken from. */
    private const int USUAL_MONTHS = 3;

    /** Beyond this a forecast says nothing. */
    private const int MOST_MONTHS = 600;

    public function __construct(private readonly NetWorthService $netWorth) {}

    /** @return array<string, mixed> */
    public function show(User $user): array
    {
        $today = Period::today();
        $days = array_map(fn (int $months) => $today->subMonthsNoOverflow($months)->toDateString(), range(0, self::USUAL_MONTHS));
        $accounts = $this->netWorth->assetsOn($user, $days);
        $goals = Goal::with('savings')->where('user_id', $user->id)->orderByRaw('target_date IS NULL')->orderBy('target_date')->orderBy('id')->get();
        $setAside = fn (int $accountId, string $day) => $goals->where('ledger_account_id', $accountId)->where('counts_all', false)
            ->reduce(fn (BigDecimal $sum, Goal $goal) => $sum->plus($this->setAside($goal, $day)), BigDecimal::of('0.00'));

        return [
            'goals' => $goals->map(function (Goal $goal) use ($accounts, $setAside, $today): array {
                $account = $accounts[$goal->ledger_account_id];
                $saved = fn (string $day) => $goal->counts_all
                    ? $this->atLeastZero($account['values'][$day]->minus($setAside($goal->ledger_account_id, $day)))
                    : $this->setAside($goal, $day);

                return $this->describe($goal, $saved, $goal->counts_all ? $account['since'] : $goal->savings->first()?->saved_on->toDateString(), $today);
            })->all(),
            'accounts' => collect($accounts)->map(function (array $account, int $id) use ($setAside, $days): array {
                $value = $account['values'][$days[0]];

                return [
                    'id' => $id,
                    'name' => $account['name'],
                    'amount' => (string) $value,
                    // Below zero when more is set aside than there is.
                    'free' => (string) $value->minus($setAside($id, $days[0])),
                ];
            })->sortBy('name')->values()->all(),
        ];
    }

    /** @param array<string, mixed> $data validated by SaveGoalRequest */
    public function create(User $user, array $data): Goal
    {
        return DB::transaction(function () use ($user, $data): Goal {
            $this->ensureOnlyOneCountsAll($data);
            $goal = Goal::create(['user_id' => $user->id, ...Arr::except($data, 'saved')]);
            $this->saveFirst($goal, $data);

            return $goal;
        });
    }

    /** @param array<string, mixed> $data validated by SaveGoalRequest */
    public function update(Goal $goal, array $data): void
    {
        DB::transaction(function () use ($goal, $data): void {
            $this->ensureOnlyOneCountsAll($data, $goal);
            $goal->update(Arr::except($data, 'saved'));
            $this->saveFirst($goal, $data);
        });
    }

    /** @param string $amount below zero to take it out of the goal */
    public function save(Goal $goal, string $date, string $amount): void
    {
        DB::transaction(function () use ($goal, $date, $amount): void {
            $goal = Goal::lockForUpdate()->findOrFail($goal->id);

            if ($goal->counts_all) {
                throw new ConflictException('This goal counts everything in its account, so there is nothing to set aside.');
            }

            $goal->savings()->create(['user_id' => $goal->user_id, 'saved_on' => $date, 'amount' => $amount]);
            $this->ensureNotBelowZero($goal, 'There is not that much in this goal.');
        });
    }

    public function removeSaving(GoalSaving $saving): void
    {
        DB::transaction(function () use ($saving): void {
            $goal = Goal::lockForUpdate()->findOrFail($saving->goal_id);
            $saving->delete();
            $this->ensureNotBelowZero($goal, 'More was taken out later. Remove that first.');
        });
    }

    /** Before a category becomes part of another. */
    public function merge(LedgerAccount $category, LedgerAccount $into): void
    {
        if (Goal::whereIn('ledger_account_id', [$category->id, $into->id])->where('counts_all', true)->count() > 1) {
            throw new ConflictException('Both have a savings goal that counts everything in them. Change one of the goals first.');
        }

        Goal::where('ledger_account_id', $category->id)->update(['ledger_account_id' => $into->id]);
    }

    /**
     * @param  callable(string): BigDecimal  $savedOn  what the goal had at the end of a day
     * @param  string|null  $since  the first day that is known
     * @return array<string, mixed>
     */
    private function describe(Goal $goal, callable $savedOn, ?string $since, CarbonImmutable $today): array
    {
        $target = BigDecimal::of($goal->target_amount);
        $saved = $savedOn($today->toDateString());
        $left = $this->atLeastZero($target->minus($saved));
        $usual = $this->usual($savedOn, $since, $today);
        $needed = $left->isZero() || $goal->target_date === null || $goal->target_date < $today
            ? null
            : $left->dividedBy($this->monthsUntil($goal->target_date, $today), 2, RoundingMode::HalfUp);

        return [
            'id' => $goal->id,
            'name' => $goal->name,
            'account_id' => $goal->ledger_account_id,
            'counts_all' => $goal->counts_all,
            'target_amount' => $goal->target_amount,
            'target_date' => $goal->target_date?->toDateString(),
            'saved' => (string) $saved,
            'left' => (string) $left,
            // Rounded down, so that 100 always means that it is reached.
            'saved_percent' => min(100, $saved->multipliedBy(100)->dividedBy($target, 0, RoundingMode::Down)->toInt()),
            'status' => match (true) {
                $left->isZero() => GoalStatus::Reached,
                $goal->target_date !== null && $goal->target_date < $today => GoalStatus::Late,
                $needed === null || $usual === null => GoalStatus::Open,
                $usual->isGreaterThanOrEqualTo($needed) => GoalStatus::OnTrack,
                default => GoalStatus::Behind,
            },
            'needed_per_month' => $needed === null ? null : (string) $needed,
            // What was really added in a month lately. Null when the goal is younger than a month.
            'usual_per_month' => $usual === null ? null : (string) $usual,
            'expected_month' => $this->expectedMonth($left, $usual, $today),
            'savings' => $goal->savings->reverse()->map(fn (GoalSaving $saving) => [
                'id' => $saving->id, 'date' => $saving->saved_on->toDateString(), 'amount' => $saving->amount,
            ])->values(),
        ];
    }

    /**
     * What was added in a month on average. The first amount is left out, because it was there when the goal began.
     *
     * @param  callable(string): BigDecimal  $savedOn
     */
    private function usual(callable $savedOn, ?string $since, CarbonImmutable $today): ?BigDecimal
    {
        for ($months = self::USUAL_MONTHS; $months > 0; $months--) {
            $day = $today->subMonthsNoOverflow($months)->toDateString();

            if ($since !== null && $since <= $day) {
                return $savedOn($today->toDateString())->minus($savedOn($day))->dividedBy($months, 2, RoundingMode::HalfUp);
            }
        }

        return null;
    }

    private function expectedMonth(BigDecimal $left, ?BigDecimal $usual, CarbonImmutable $today): ?string
    {
        if ($left->isZero() || $usual === null || ! $usual->isPositive()) {
            return null;
        }

        $months = $left->dividedBy($usual, 0, RoundingMode::Up);

        return $months->isGreaterThan(self::MOST_MONTHS) ? null : $today->startOfMonth()->addMonths($months->toInt())->format('Y-m');
    }

    /** Counted in calendar months, so from any day in December to any day in June there are 6. */
    private function monthsUntil(CarbonImmutable|\DateTimeInterface $date, CarbonImmutable $today): int
    {
        return max(1, ((int) $date->format('Y') - $today->year) * 12 + (int) $date->format('n') - $today->month);
    }

    /**
     * What was there before, for a goal that has no amounts of its own yet.
     *
     * @param  array<string, mixed>  $data
     */
    private function saveFirst(Goal $goal, array $data): void
    {
        $saved = (string) ($data['saved'] ?? '0');

        if (! $goal->counts_all && BigDecimal::of($saved)->isPositive() && $goal->savings()->doesntExist()) {
            $this->save($goal, Period::today()->toDateString(), $saved);
        }
    }

    private function setAside(Goal $goal, string $day): BigDecimal
    {
        return $goal->savings
            ->filter(fn (GoalSaving $saving) => $saving->saved_on->toDateString() <= $day)
            ->reduce(fn (BigDecimal $sum, GoalSaving $saving) => $sum->plus($saving->amount), BigDecimal::of('0.00'));
    }

    private function atLeastZero(BigDecimal $amount): BigDecimal
    {
        return $amount->isNegative() ? BigDecimal::of('0.00') : $amount;
    }

    /** @param array<string, mixed> $data */
    private function ensureOnlyOneCountsAll(array $data, ?Goal $except = null): void
    {
        // Two goals saved at the same moment wait for each other here.
        LedgerAccount::whereKey($data['ledger_account_id'])->lockForUpdate()->first();

        if (! $data['counts_all']) {
            return;
        }

        $other = Goal::where('ledger_account_id', $data['ledger_account_id'])->where('counts_all', true)->when($except, fn ($query) => $query->whereKeyNot($except->id))->value('name');

        if ($other !== null) {
            throw new ConflictException("“{$other}” already counts everything in this account. Choose “Only what I set aside” for one of the two.");
        }
    }

    private function ensureNotBelowZero(Goal $goal, string $message): void
    {
        if (BigDecimal::of($goal->savings()->sum('amount'))->isNegative()) {
            throw new ConflictException($message);
        }
    }
}
