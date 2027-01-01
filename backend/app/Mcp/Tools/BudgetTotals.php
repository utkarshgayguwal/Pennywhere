<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Budgets\BudgetService;
use App\Services\Reports\Period;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('The budgets of one month: each limit, how much of it is spent and what is left. "total" adds up the monthly limits, "per_day" is what may still go each day until the month ends, and "without_budget" is spending that no budget covers.')]
class BudgetTotals extends MoneyTool
{
    public function __construct(private readonly BudgetService $budgets) {}

    public function schema(JsonSchema $schema): array
    {
        return ['month' => $schema->string()->description('The month, such as 2026-04.')->required()];
    }

    protected function rules(): array
    {
        return ['month' => ['required', 'date_format:Y-m', 'after_or_equal:2000-01', 'before_or_equal:2099-12']];
    }

    protected function answer(User $user, array $input): array
    {
        $budgets = $this->budgets->show($user, Period::month($input['month']));

        return [
            ...Arr::only($budgets, ['month', 'total', 'per_day', 'without_budget']),
            'budgets' => array_map(fn (array $budget) => [...$budget, 'category' => $budget['category']['name']], $budgets['items']),
        ];
    }
}
