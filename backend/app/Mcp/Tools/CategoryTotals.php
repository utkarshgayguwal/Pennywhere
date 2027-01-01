<?php

namespace App\Mcp\Tools;

use App\Enums\CategoryKind;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Reports\CategoryReport;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('The total of every category in a period, the largest first, and month by month. Sub-categories are listed separately and are already part of their category, so never add them to it. Refunds are taken off.')]
class CategoryTotals extends MoneyTool
{
    public function __construct(private readonly CategoryReport $report, private readonly LedgerTotals $totals) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->format('date')->description('First day, such as 2026-04-01.')->required(),
            'to' => $schema->string()->format('date')->description('Last day, such as 2026-04-30.')->required(),
            'kind' => $schema->string()->enum(array_column(CategoryKind::cases(), 'value'))->description('"expense" is spending. Left out, it is spending.')->default('expense'),
        ];
    }

    protected function rules(): array
    {
        return [...$this->periodRules(), 'kind' => ['nullable', Rule::enum(CategoryKind::class)]];
    }

    protected function answer(User $user, array $input): array
    {
        $period = Period::between($input['from'], $input['to']);
        $kind = CategoryKind::from($input['kind'] ?? CategoryKind::Expense->value);
        $report = $this->report->show($user, $period, $kind);
        $amounts = $this->totals->byAccount($user, $period, $kind);

        return [
            'from' => $input['from'],
            'to' => $input['to'],
            'kind' => $kind->value,
            'total' => $report['total'],
            'categories' => array_map(fn (array $category) => [
                'name' => $category['name'],
                'total' => $category['total'],
                'by_month' => array_combine($report['months'], $category['amounts']),
            ], $report['categories']),
            'sub_categories' => $user->ledgerAccounts()->with('parent')->whereKey(array_keys($amounts))->whereNotNull('parent_id')->get()
                ->sort(fn (LedgerAccount $a, LedgerAccount $b) => $amounts[$b->id]->compareTo($amounts[$a->id]))
                ->map(fn (LedgerAccount $category) => [
                    'category' => $category->parent->name,
                    'name' => $category->name,
                    'total' => (string) $amounts[$category->id],
                ])->values()->all(),
        ];
    }
}
