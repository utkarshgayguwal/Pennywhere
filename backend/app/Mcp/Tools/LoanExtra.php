<?php

namespace App\Mcp\Tools;

use App\Models\Loan;
use App\Models\User;
use App\Services\Loans\LoanService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('What paying more on a loan would change: the new end, the months saved and the interest saved. Nothing is paid or saved. Ask for the loans first to get the "id".')]
class LoanExtra extends MoneyTool
{
    public function __construct(private readonly LoanService $loans) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'loan_id' => $schema->integer()->description('The "id" of the loan.')->required(),
            'extra' => $schema->string()->description('Rupees on top of every EMI, such as "2000". Left out, it is nothing.'),
            'once' => $schema->string()->description('Rupees paid once, today, such as "50000". Left out, it is nothing.'),
        ];
    }

    protected function rules(): array
    {
        $amount = ['nullable', 'string', 'decimal:0,2', 'gte:0', 'max:9999999999999'];

        return ['loan_id' => ['required', 'integer'], 'extra' => $amount, 'once' => $amount];
    }

    protected function answer(User $user, array $input): array
    {
        $loan = Loan::where('user_id', $user->id)->find($input['loan_id'])
            ?? throw ValidationException::withMessages(['loan_id' => 'There is no such loan. Ask for the loans first.']);
        $extra = $input['extra'] ?? '0';
        $plan = $this->loans->plan($loan, $extra, $input['once'] ?? '0');

        return [
            'name' => $loan->name,
            'extra_per_month' => $extra,
            // At most what is still owed.
            ...Arr::only($plan, ['once', 'months_saved', 'interest_saved']),
            'months_left' => $plan['months'],
            'ends_on' => $plan['end'],
            'interest_left' => $plan['interest'],
        ];
    }
}
