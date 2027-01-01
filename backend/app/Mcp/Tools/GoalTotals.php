<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Goals\GoalService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Every savings goal: how much is saved, what is left, and whether the user gets there in time. "needed_per_month" reaches it by its date, "usual_per_month" is what was really added lately, and "expected_month" is when it is reached at that speed.')]
class GoalTotals extends MoneyTool
{
    public function __construct(private readonly GoalService $goals) {}

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    protected function rules(): array
    {
        return [];
    }

    protected function answer(User $user, array $input): array
    {
        return ['goals' => array_map(fn (array $goal) => [
            ...Arr::only($goal, ['name', 'target_amount', 'target_date', 'saved', 'left', 'saved_percent', 'needed_per_month', 'usual_per_month', 'expected_month']),
            'status' => $goal['status']->value,
        ], $this->goals->show($user)['goals'])];
    }
}
