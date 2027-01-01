<?php

namespace App\Mcp\Tools;

use App\Enums\ImportStatus;
use App\Models\User;
use App\Services\Ledger\MonthCloseService;
use App\Services\Transactions\TransactionService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('How complete the records are, to judge how far the totals can be trusted: the first month, payments whose category still needs a look, statements that wait to be added, and months that are over but not closed yet. A closed month agrees with the bank.')]
class RecordsStatus extends MoneyTool
{
    public function __construct(private readonly MonthCloseService $months, private readonly TransactionService $transactions) {}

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
        $months = collect($this->months->listFor($user));
        [$closed, $open] = $months->partition('status', 'closed');

        return [
            'first_month' => $months->last()['month'] ?? null,
            'payments_to_review' => $this->transactions->countFor($user, ['needs_review' => true]),
            'statements_waiting' => $user->statementImports()->where('status', ImportStatus::Ready)->count(),
            'closed_months' => $closed->count(),
            'months_to_close' => $open->where('has_ended', true)->pluck('month')->values()->all(),
        ];
    }
}
