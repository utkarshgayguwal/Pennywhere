<?php

namespace App\Services\Recurring;

use App\Enums\RecurringStatus;
use App\Models\BankTransaction;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * When recurring payments are due. Statements arrive late, so a payment can be made and not yet be known.
 * A due date only counts as missed when a statement reaches past it.
 */
class RecurringSchedule
{
    /** @var array<int, array<int, string>> user id => bank account id => date of its newest transaction */
    private array $knownUntil = [];

    /** @return Collection<int, RecurringItem> with everything needed to work out dates */
    public function activeItems(User $user): Collection
    {
        return $user->recurringItems()->where('status', RecurringStatus::Active)->with('merchant', 'payments')->get();
    }

    /**
     * Payments expected within a period and not seen yet, by date.
     *
     * @param  Collection<int, RecurringItem>  $items
     * @return list<array{item: RecurringItem, date: CarbonImmutable, amount: BigDecimal}>
     */
    public function due(Collection $items, Period $period): array
    {
        $due = [];

        foreach ($items as $item) {
            for ($count = $this->firstOpen($item); ($date = $item->dueDate($count)) <= $period->to; $count++) {
                if ($date >= $period->from) {
                    $due[] = ['item' => $item, 'date' => $date, 'amount' => $item->amount()];
                }
            }
        }

        usort($due, fn (array $a, array $b) => $a['date'] <=> $b['date'] ?: $a['item']->id <=> $b['item']->id);

        return $due;
    }

    /** @return list<array{item_id: int, name: string, date: string, amount: string, is_paid: bool}> */
    public function calendar(User $user, Period $period): array
    {
        $items = $this->activeItems($user);
        $entry = fn (RecurringItem $item, CarbonImmutable $date, string $amount, bool $isPaid) => [
            'item_id' => $item->id, 'name' => $item->merchant->name, 'date' => $date->toDateString(), 'amount' => $amount, 'is_paid' => $isPaid,
        ];
        $entries = array_map(fn (array $due) => $entry($due['item'], $due['date'], (string) $due['amount'], false), $this->due($items, $period));

        foreach ($items as $item) {
            foreach ($item->payments as $payment) {
                $date = $payment->transaction_date->toImmutable();

                if ($date >= $period->from && $date <= $period->to) {
                    $entries[] = $entry($item, $date, $payment->amount, true);
                }
            }
        }

        usort($entries, fn (array $a, array $b) => [$a['date'], $a['item_id']] <=> [$b['date'], $b['item_id']]);

        return $entries;
    }

    public function nextDate(RecurringItem $item): CarbonImmutable
    {
        return $item->dueDate($this->firstOpen($item));
    }

    /** The due date that passed without a payment, which may mean it has stopped. */
    public function missedDate(RecurringItem $item): ?CarbonImmutable
    {
        return $this->firstOpen($item) > 1 ? $item->dueDate() : null;
    }

    /** How many payments after the last one is the first that no statement has reached yet. */
    private function firstOpen(RecurringItem $item): int
    {
        $known = $this->knownUntil($item)->subDays($item->frequency->tolerance());

        for ($count = 1; $item->dueDate($count) < $known; $count++);

        return $count;
    }

    private function knownUntil(RecurringItem $item): CarbonImmutable
    {
        $this->knownUntil[$item->user_id] ??= BankTransaction::where('user_id', $item->user_id)
            ->whereNotNull('journal_entry_id')
            ->toBase()
            ->groupBy('bank_account_id')
            ->selectRaw('bank_account_id, MAX(transaction_date) AS newest')
            ->pluck('newest', 'bank_account_id')
            ->all();

        return CarbonImmutable::parse($this->knownUntil[$item->user_id][$item->lastPayment()->bank_account_id]);
    }
}
