<?php

namespace App\Services\Reports;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Models\User;
use Brick\Math\BigDecimal;

/**
 * Where money came from in a period and where it went. Both sides add up to the same total: what is left over is kept in
 * the bank or in cash, and what was missing came from there.
 */
class MoneyFlow
{
    public function __construct(private readonly LedgerTotals $totals) {}

    /** @return array{total: string, in: list<array<string, mixed>>, out: list<array<string, mixed>>} the largest amounts first */
    public function show(User $user, Period $period): array
    {
        $sides = ['in' => [], 'out' => []];
        $kept = BigDecimal::of('0.00');

        foreach ($this->totals->flows($user, $period) as $flow) {
            $kept = $kept->plus($flow->amount);
            $isIn = $flow->amount->isPositive();
            $sides[$isIn ? 'in' : 'out'][] = [
                'id' => $flow->id,
                'name' => $flow->name,
                'colour' => $flow->colour,
                'kind' => $flow->subtype === AccountSubtype::Person->value
                    ? ($isIn ? 'from_people' : 'to_people')
                    : $this->kind(AccountType::from($flow->type), $isIn),
                'amount' => $flow->amount->abs(),
            ];
        }

        if (! $kept->isZero()) {
            $sides[$kept->isPositive() ? 'out' : 'in'][] = [
                'id' => null, 'name' => null, 'colour' => null, 'kind' => $kept->isPositive() ? 'kept' : 'savings', 'amount' => $kept->abs(),
            ];
        }

        $total = array_reduce($sides['in'], fn (BigDecimal $sum, array $flow) => $sum->plus($flow['amount']), BigDecimal::of('0.00'));

        return ['total' => (string) $total, ...array_map($this->sorted(...), $sides)];
    }

    /** What the screen has to call it. Money can go the unusual way too, such as a refund for spending of an earlier month. */
    private function kind(AccountType $type, bool $isIn): string
    {
        return match ($type) {
            AccountType::Income => $isIn ? 'income' : 'returned',
            AccountType::Expense => $isIn ? 'refund' : 'spending',
            AccountType::Asset => $isIn ? 'withdrawn' : 'invested',
            default => $isIn ? 'borrowed' : 'paid_back',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $flows
     * @return list<array<string, mixed>>
     */
    private function sorted(array $flows): array
    {
        usort($flows, fn (array $a, array $b) => $b['amount']->compareTo($a['amount']));

        return array_map(fn (array $flow) => [...$flow, 'amount' => (string) $flow['amount']], $flows);
    }
}
