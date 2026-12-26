<?php

namespace App\Services\Reports;

use App\Enums\CategoryKind;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * What went into each top-level category, month by month. Sub-categories are part of their parent.
 */
class CategoryReport
{
    public function __construct(private readonly LedgerTotals $totals) {}

    /** @return array{months: list<string>, categories: list<array{id: int, name: string, amounts: list<string>, total: string, average: string}>, amounts: list<string>, total: string, average: string} */
    public function show(User $user, Period $period, CategoryKind $kind): array
    {
        $months = $period->monthNames();
        $byCategory = $this->totals->byTopCategoryAndMonth($user, $period, $kind);
        $names = $user->ledgerAccounts()->whereKey(array_keys($byCategory))->pluck('name', 'id');
        $row = function (array $amounts) use ($months): array {
            $total = array_reduce($amounts, fn (BigDecimal $sum, BigDecimal $amount) => $sum->plus($amount), BigDecimal::of('0.00'));

            return [
                'amounts' => array_map(fn (string $month) => (string) ($amounts[$month] ?? '0.00'), $months),
                'total' => $total,
                'average' => (string) $total->dividedBy(count($months), 2, RoundingMode::HalfUp),
            ];
        };

        $categories = array_map(fn (int $id, array $amounts) => ['id' => $id, 'name' => $names[$id], ...$row($amounts)], array_keys($byCategory), $byCategory);
        usort($categories, fn (array $a, array $b) => $b['total']->compareTo($a['total']) ?: $a['name'] <=> $b['name']);
        $all = $row($this->totals->byMonth($user, $period, $kind));

        return [
            'months' => $months,
            'categories' => array_map(fn (array $category) => [...$category, 'total' => (string) $category['total']], $categories),
            ...$all,
            'total' => (string) $all['total'],
        ];
    }

    /**
     * The same table for a file.
     *
     * @return array{list<string>, list<list<string>>} headings and rows
     */
    public function table(User $user, Period $period, CategoryKind $kind): array
    {
        $report = $this->show($user, $period, $kind);
        $row = fn (string $name, array $item) => [$name, ...$item['amounts'], $item['total'], $item['average']];

        return [
            ['Category', ...$report['months'], 'Total', 'Average per month'],
            [...array_map(fn (array $category) => $row($category['name'], $category), $report['categories']), $row('All', $report)],
        ];
    }
}
