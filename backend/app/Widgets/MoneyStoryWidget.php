<?php

namespace App\Widgets;

use App\Enums\CategoryKind;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use App\Services\Transactions\TransactionService;
use Brick\Math\BigDecimal;

/**
 * The facts for a few plain sentences about a period. Fixed rules pick them, and the screen words them.
 */
class MoneyStoryWidget implements Widget
{
    public function __construct(private readonly LedgerTotals $totals, private readonly TransactionService $transactions) {}

    public function data(User $user, Period $period): array
    {
        $previous = $period->previous();
        [$from, $to] = $previous->dates();
        $now = $this->totals->byTopCategory($user, $period);
        $before = $this->totals->byTopCategory($user, $previous);
        $spent = $this->sum($now);
        $spentBefore = $this->sum($before);
        $earned = $this->totals->total($user, $period, CategoryKind::Income);

        return [
            'spent' => (string) $spent,
            'earned' => (string) $earned,
            'kept' => (string) $earned->minus($spent),
            // Without spending before, every category would seem to have grown.
            'comparison' => $before === [] ? null : [
                'from' => $from,
                'to' => $to,
                'change' => (string) $spent->minus($spentBefore),
                ...$this->largestChanges($user, $now, $before),
            ],
            'largest_payment' => $this->largestPayment($user, $period),
        ];
    }

    /**
     * @param  array<int, BigDecimal>  $now
     * @param  array<int, BigDecimal>  $before
     * @return array{grew: ?array<string, mixed>, fell: ?array<string, mixed>}
     */
    private function largestChanges(User $user, array $now, array $before): array
    {
        $changes = [];

        foreach (array_keys($now + $before) as $id) {
            $changes[$id] = ($now[$id] ?? BigDecimal::zero())->minus($before[$id] ?? BigDecimal::zero());
        }

        uasort($changes, fn (BigDecimal $a, BigDecimal $b) => $b->compareTo($a));
        $grew = array_key_first($changes);
        $fell = array_key_last($changes);
        $names = $user->ledgerAccounts()->whereKey([$grew, $fell])->pluck('name', 'id');
        $describe = fn (int $id) => [
            'id' => $id,
            'name' => $names[$id],
            'amount' => (string) ($now[$id] ?? BigDecimal::zero())->toScale(2),
            'change' => (string) $changes[$id]->abs()->toScale(2),
        ];

        return [
            'grew' => $changes[$grew]->isPositive() ? $describe($grew) : null,
            'fell' => $changes[$fell]->isNegative() ? $describe($fell) : null,
        ];
    }

    /** @return array{name: string, date: string, amount: string}|null */
    private function largestPayment(User $user, Period $period): ?array
    {
        [$from, $to] = $period->dates();
        $payment = $this->transactions->listFor($user, [
            'kind' => CategoryKind::Expense->value, 'direction' => 'out', 'from' => $from, 'to' => $to, 'sort' => '-amount',
        ])->first();

        return match (true) {
            $payment instanceof BankTransaction => [
                'name' => $payment->merchant->name ?? $payment->narration,
                'date' => $payment->transaction_date->toDateString(),
                'amount' => $payment->amount,
            ],
            $payment instanceof JournalEntry => [
                'name' => $payment->description,
                'date' => $payment->entry_date->toDateString(),
                'amount' => $payment->amount(),
            ],
            default => null,
        };
    }

    /** @param array<int, BigDecimal> $amounts */
    private function sum(array $amounts): BigDecimal
    {
        return array_reduce($amounts, fn (BigDecimal $sum, BigDecimal $amount) => $sum->plus($amount), BigDecimal::of('0.00'));
    }
}
