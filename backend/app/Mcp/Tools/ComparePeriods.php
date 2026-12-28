<?php

namespace App\Mcp\Tools;

use App\Enums\CategoryKind;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Compares two periods: spent, earned, invested, and spending in every category. "difference" is the period less the earlier one, already worked out. When the period is still running, choose as many days of the earlier one, or the comparison is unfair.')]
class ComparePeriods extends MoneyTool
{
    public function __construct(private readonly LedgerTotals $totals) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->format('date')->description('First day of the period, such as 2026-04-01.')->required(),
            'to' => $schema->string()->format('date')->description('Last day of the period, such as 2026-04-30.')->required(),
            'earlier_from' => $schema->string()->format('date')->description('First day of the period to compare with.')->required(),
            'earlier_to' => $schema->string()->format('date')->description('Last day of the period to compare with.')->required(),
        ];
    }

    protected function rules(): array
    {
        return [...$this->periodRules(), ...$this->periodRules('earlier_from', 'earlier_to')];
    }

    protected function answer(User $user, array $input): array
    {
        $period = Period::between($input['from'], $input['to']);
        $earlier = Period::between($input['earlier_from'], $input['earlier_to']);
        $total = fn (CategoryKind $kind) => $this->compare($this->totals->total($user, $period, $kind), $this->totals->total($user, $earlier, $kind));

        $now = $this->totals->byTopCategory($user, $period);
        $before = $this->totals->byTopCategory($user, $earlier);
        $names = $user->ledgerAccounts()->whereKey(array_keys($now + $before))->orderBy('name')->pluck('name', 'id');

        return [
            ...$input,
            'spent' => $total(CategoryKind::Expense),
            'earned' => $total(CategoryKind::Income),
            'invested' => $total(CategoryKind::Investment),
            'spending_by_category' => $names->map(fn (string $name, int $id) => [
                'name' => $name,
                ...$this->compare($now[$id] ?? BigDecimal::of('0.00'), $before[$id] ?? BigDecimal::of('0.00')),
            ])->values()->all(),
        ];
    }

    /** @return array{amount: string, earlier: string, difference: string} */
    private function compare(BigDecimal $amount, BigDecimal $earlier): array
    {
        return ['amount' => (string) $amount, 'earlier' => (string) $earlier, 'difference' => (string) $amount->minus($earlier)];
    }
}
