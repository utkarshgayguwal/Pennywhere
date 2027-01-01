<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Loans\LoanService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('What is still owed on each loan and on all of them, the EMIs of a month, when each loan ends and the interest still to pay. It assumes that every EMI is paid on time and the rate stays the same. Use the "id" of a loan to ask what paying extra changes.')]
class LoanTotals extends MoneyTool
{
    public function __construct(private readonly LoanService $loans) {}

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
        $loans = $this->loans->show($user);

        return [
            'total_owed' => $loans['total'],
            'monthly_emis' => $loans['monthly'],
            'loans' => array_map(fn (array $loan) => [
                ...Arr::only($loan, ['id', 'name', 'owed', 'yearly_rate', 'emi', 'next_due', 'next_interest']),
                'months_left' => $loan['plan']['months'],
                'ends_on' => $loan['plan']['end'],
                'interest_left' => $loan['plan']['interest'],
            ], $loans['loans']),
        ];
    }
}
