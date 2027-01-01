<?php

namespace App\Mcp\Tools;

use App\Enums\AccountType;
use App\Models\User;
use App\Services\NetWorth\NetWorthService;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('What the user owns less what they owe, today and at the end of each of the last months, up to 24. Also the money in all bank accounts together, what people owe the user and the user owes people, and every other thing owned or owed, such as funds. "is_incomplete" means that the user still has to enter what it is worth.')]
class NetWorthTotals extends MoneyTool
{
    public function __construct(private readonly NetWorthService $netWorth) {}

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
        $worth = $this->netWorth->show($user);
        [$people, $others] = $worth['accounts']->partition('is_person');
        [$banks, $others] = $others->partition('is_bank');
        [$debts, $claims] = $people->partition(fn (array $person) => $person['type'] === AccountType::Liability);

        return [
            ...Arr::only($worth, ['owned', 'owed', 'net_worth', 'change']),
            'in_banks' => $this->sum($banks),
            // Never who they are.
            'owed_by_people' => $this->sum($claims),
            'owed_to_people' => $this->sum($debts),
            'others' => $others->map(fn (array $account) => [
                'name' => $account['name'],
                'is_debt' => $account['type'] === AccountType::Liability,
                'amount' => $account['amount'],
                'is_incomplete' => $account['needs_value'],
            ])->values()->all(),
            'months' => array_map(fn (array $month) => Arr::only($month, ['month', 'owned', 'owed', 'net_worth']), $worth['months']),
        ];
    }

    /** @param Collection<int, array<string, mixed>> $accounts */
    private function sum(Collection $accounts): string
    {
        return (string) $accounts->reduce(fn (BigDecimal $sum, array $account) => $sum->plus($account['amount']), BigDecimal::of('0.00'));
    }
}
