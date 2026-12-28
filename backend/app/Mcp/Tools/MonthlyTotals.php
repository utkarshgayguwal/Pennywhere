<?php

namespace App\Mcp\Tools;

use App\Enums\CategoryKind;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Earned, spent and invested month by month, for trends, averages and the most expensive month. "average" counts only months that are over and in which the records had begun. "kept_percent" is the share of the earnings of the whole period that was not spent.')]
class MonthlyTotals extends MoneyTool
{
    private const int MOST_MONTHS = 36;

    public function __construct(private readonly LedgerTotals $totals) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->description('First month, such as 2026-01.')->required(),
            'to' => $schema->string()->description('Last month, such as 2026-06. At most 36 months in all.')->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m', 'after_or_equal:2000-01'],
            'to' => ['required', 'date_format:Y-m', 'after_or_equal:from', 'before_or_equal:2099-12'],
        ];
    }

    protected function answer(User $user, array $input): array
    {
        $period = Period::between(Period::month($input['from'])->dates()[0], Period::month($input['to'])->dates()[1]);
        $names = $period->monthNames();

        if (count($names) > self::MOST_MONTHS) {
            throw ValidationException::withMessages(['to' => 'Ask for at most '.self::MOST_MONTHS.' months.']);
        }

        $zero = BigDecimal::of('0.00');
        $byMonth = [
            'earned' => $this->totals->byMonth($user, $period, CategoryKind::Income),
            'spent' => $this->totals->byMonth($user, $period, CategoryKind::Expense),
            'invested' => $this->totals->byMonth($user, $period, CategoryKind::Investment),
        ];
        $sum = fn (string $what, array $months) => array_reduce($months, fn (BigDecimal $sum, string $month) => $sum->plus($byMonth[$what][$month] ?? $zero), $zero);

        $since = $user->journalEntries()->min('entry_date');
        $full = array_values(array_filter($names, fn (string $month) => $since !== null && $month >= substr($since, 0, 7) && Period::month($month)->hasEnded()));
        $average = fn (string $what) => (string) $sum($what, $full)->dividedBy(count($full), 2, RoundingMode::HalfUp);
        $earned = $sum('earned', $names);
        $spent = $sum('spent', $names);

        return [
            ...$input,
            'months' => array_map(fn (string $month) => [
                'month' => $month,
                ...array_map(fn (array $amounts) => (string) ($amounts[$month] ?? $zero), $byMonth),
            ], $names),
            'total' => ['earned' => (string) $earned, 'spent' => (string) $spent, 'invested' => (string) $sum('invested', $names)],
            'average' => $full === [] ? null : [
                'months_counted' => count($full),
                'earned' => $average('earned'),
                'spent' => $average('spent'),
                'invested' => $average('invested'),
            ],
            'kept_percent' => $earned->isPositive() ? (string) $earned->minus($spent)->multipliedBy(100)->dividedBy($earned, 1, RoundingMode::HalfUp) : null,
        ];
    }
}
