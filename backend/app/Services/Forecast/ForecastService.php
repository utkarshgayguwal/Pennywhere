<?php

namespace App\Services\Forecast;

use App\Enums\Direction;
use App\Models\PlannedAmount;
use App\Models\User;
use App\Services\Recurring\RecurringSchedule;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the bank accounts will probably hold at the end of the coming months: what they hold now, plus the usual income,
 * less recurring payments on their due dates and the usual other spending, with what the user has planned.
 */
class ForecastService
{
    /** How many full months the usual amounts are taken from. */
    private const int USUAL_MONTHS = 3;

    private const int PAST_SHOWN = 6;

    /** With more months than this missing from the statements, a forecast would mostly be a guess. */
    private const int MOST_MISSING = 2;

    /** A statement ends with its last payment. This close to the end of the month, the month counts as complete. */
    private const int DAYS_WITHOUT_PAYMENT = 5;

    /** The first days of a month in which the records can start and still show all of it. */
    private const int FULL_FROM_DAY = 7;

    public function __construct(private readonly BankMovements $movements, private readonly RecurringSchedule $schedule) {}

    /**
     * @param  int  $ahead  how many months after this one
     * @return array<string, mixed>
     */
    public function show(User $user, int $ahead): array
    {
        $planned = PlannedAmount::where('user_id', $user->id)->orderBy('month')->orderBy('id')->get();
        $known = $this->movements->lastDay($user);
        $thisMonth = Period::today()->startOfMonth();
        $start = $known === null ? $thisMonth : $this->firstOpenMonth($known)->min($thisMonth);
        $usualMonths = $known === null ? null : $this->usualMonths($user, $start);
        $reply = [
            // Why there is no forecast, or null when there is one.
            'problem' => match (true) {
                $known === null => 'no_records',
                $start < $thisMonth->subMonths(self::MOST_MISSING) => 'old_records',
                $usualMonths === null => 'too_short',
                default => null,
            },
            'known_until' => $known?->toDateString(),
            'now' => (string) $this->movements->balance($user),
            'usual' => null,
            'past' => [],
            'months' => [],
            'runs_out' => null,
            'planned' => $planned->map(fn (PlannedAmount $item) => [
                ...$item->only('id', 'name', 'direction', 'amount', 'is_monthly'),
                'month' => $item->month->format('Y-m'),
                'is_over' => ! $item->is_monthly && $item->month < $start,
            ])->all(),
        ];

        return $reply['problem'] === null ? [...$reply, ...$this->work($user, $planned, $start, $usualMonths, $thisMonth->addMonths($ahead))] : $reply;
    }

    /**
     * @param  Collection<int, PlannedAmount>  $planned
     * @param  list<string>  $usualMonths
     * @return array<string, mixed>
     */
    private function work(User $user, Collection $planned, CarbonImmutable $start, array $usualMonths, CarbonImmutable $last): array
    {
        $moved = $this->movements->byMonth($user);
        $recurring = $this->movements->recurringByMonth($user);
        $in = fn (string $month) => $moved[$month]['in'] ?? $this->zero();
        // Recurring payments are counted on their own dates, so they are no part of the other spending.
        $other = fn (string $month) => $this->atLeastZero(($moved[$month]['out'] ?? $this->zero())->minus($recurring[$month] ?? $this->zero()));
        $usual = ['in' => $this->average($usualMonths, $in), 'other' => $this->average($usualMonths, $other)];

        $items = $this->schedule->activeItems($user);
        $end = $this->movements->balance($user);
        $past = $this->past($moved, $end, $start);
        $months = [];

        for ($month = $start; $month <= $last; $month = $month->addMonth()) {
            $name = $month->format('Y-m');
            $plans = $this->plansIn($planned, $month, $usualMonths);
            $extra = fn (Direction $direction) => $plans->where('direction', $direction)
                ->reduce(fn (BigDecimal $sum, array $plan) => $sum->plus($plan['amount']), $this->zero());
            // Some of it is already in the records, in a month that they show only in part.
            $toCome = $this->atLeastZero($usual['in']->plus($extra(Direction::In))->minus($in($name)));
            $toSpend = $this->atLeastZero($usual['other']->plus($extra(Direction::Out))->minus($other($name)));
            $due = array_reduce(
                $this->schedule->due($items, Period::month($name)),
                fn (BigDecimal $sum, array $payment) => $sum->plus($payment['amount']),
                $this->zero(),
            );
            $end = $end->plus($toCome)->minus($due)->minus($toSpend);

            $months[] = [
                'month' => $name,
                // Part of it is in the records already, so the sums are only what is still to come.
                'is_rest' => isset($moved[$name]),
                'in' => (string) $toCome,
                'recurring' => (string) $due,
                'other' => (string) $toSpend,
                'end' => (string) $end,
                'planned' => $plans->map(fn (array $plan) => [...$plan, 'amount' => (string) $plan['amount']])->values()->all(),
            ];
        }

        return [
            'usual' => ['months' => $usualMonths, 'in' => (string) $usual['in'], 'other' => (string) $usual['other']],
            'past' => $past,
            'months' => $months,
            'runs_out' => array_find($months, fn (array $month) => str_starts_with($month['end'], '-'))['month'] ?? null,
        ];
    }

    private function firstOpenMonth(CarbonImmutable $known): CarbonImmutable
    {
        $month = $known->startOfMonth();

        return $known->day > $known->daysInMonth - self::DAYS_WITHOUT_PAYMENT ? $month->addMonth() : $month;
    }

    /** @return list<string>|null the full months just before the forecast */
    private function usualMonths(User $user, CarbonImmutable $start): ?array
    {
        $first = $this->movements->firstDay($user);
        $since = $first->day > self::FULL_FROM_DAY ? $first->startOfMonth()->addMonth() : $first;

        return Period::month($start->format('Y-m'))->monthsBefore(self::USUAL_MONTHS, $since->toDateString())?->monthNames();
    }

    /**
     * @param  list<string>  $months
     * @param  callable(string): BigDecimal  $amount
     */
    private function average(array $months, callable $amount): BigDecimal
    {
        return array_reduce($months, fn (BigDecimal $sum, string $month) => $sum->plus($amount($month)), $this->zero())
            ->dividedBy(count($months), 2, RoundingMode::HalfUp);
    }

    /**
     * What the accounts held at the end of the last months that are known.
     *
     * @param  array<string, array{in: BigDecimal, out: BigDecimal}>  $moved
     * @return list<array{month: string, end: string}>
     */
    private function past(array $moved, BigDecimal $now, CarbonImmutable $start): array
    {
        $months = [];
        $end = $now;

        // Back from today, taking off each month to get to the end of the one before.
        for ($month = Period::today()->startOfMonth()->max($start); count($months) < self::PAST_SHOWN && $month->format('Y-m') >= array_key_first($moved); $month = $month->subMonth()) {
            $name = $month->format('Y-m');

            if ($month < $start) {
                array_unshift($months, ['month' => $name, 'end' => (string) $end]);
            }

            $end = $end->minus($moved[$name]['in'] ?? $this->zero())->plus($moved[$name]['out'] ?? $this->zero());
        }

        return $months;
    }

    /**
     * A monthly plan slowly becomes part of the usual amounts once it has started. Only the rest is added, so that a
     * raise is not counted twice.
     *
     * @param  Collection<int, PlannedAmount>  $planned
     * @param  list<string>  $usualMonths
     * @return \Illuminate\Support\Collection<int, array{name: string, direction: Direction, amount: BigDecimal}>
     */
    private function plansIn(Collection $planned, CarbonImmutable $month, array $usualMonths): \Illuminate\Support\Collection
    {
        return $planned->toBase()
            ->filter(fn (PlannedAmount $item) => $item->is_monthly ? $item->month <= $month : $item->month->format('Y-m') === $month->format('Y-m'))
            ->map(function (PlannedAmount $item) use ($usualMonths): array {
                $without = count(array_filter($usualMonths, fn (string $usual) => $usual < $item->month->format('Y-m')));
                $amount = BigDecimal::of($item->amount);

                return [
                    'name' => $item->name,
                    'direction' => $item->direction,
                    'amount' => $item->is_monthly ? $amount->multipliedBy($without)->dividedBy(count($usualMonths), 2, RoundingMode::HalfUp) : $amount,
                ];
            })
            ->reject(fn (array $plan) => $plan['amount']->isZero());
    }

    private function atLeastZero(BigDecimal $amount): BigDecimal
    {
        return $amount->isNegative() ? $this->zero() : $amount;
    }

    private function zero(): BigDecimal
    {
        return BigDecimal::of('0.00');
    }
}
