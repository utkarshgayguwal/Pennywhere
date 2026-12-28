<?php

namespace App\Mcp\Tools;

use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Recurring\RecurringSchedule;
use App\Services\Recurring\RecurringService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('What leaves every month regardless, as of today: the average monthly cost of all payments that repeat, and of each kind, such as subscriptions, bills, EMIs and investments (SIPs). It does not say which shops they are.')]
class RecurringTotals extends MoneyTool
{
    public function __construct(private readonly RecurringSchedule $schedule) {}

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
        $items = $this->schedule->activeItems($user);

        return [
            'monthly_total' => (string) RecurringService::monthlyTotal($items),
            'count' => $items->count(),
            'kinds' => $items->groupBy(fn (RecurringItem $item) => $item->kind->value)->map(fn (Collection $some, string $kind) => [
                'kind' => $kind,
                'count' => $some->count(),
                'monthly_total' => (string) RecurringService::monthlyTotal($some),
            ])->values()->all(),
        ];
    }
}
