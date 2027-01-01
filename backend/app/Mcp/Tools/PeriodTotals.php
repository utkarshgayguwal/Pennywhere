<?php

namespace App\Mcp\Tools;

use App\Enums\CategoryKind;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('How much was earned, spent, invested, paid on loans and lent to people in a period, and what was left over. "lent_to_people" is below zero when more came from people than went to them.')]
class PeriodTotals extends MoneyTool
{
    public function __construct(private readonly LedgerTotals $totals) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->format('date')->description('First day, such as 2026-04-01.')->required(),
            'to' => $schema->string()->format('date')->description('Last day, such as 2026-04-30.')->required(),
        ];
    }

    protected function rules(): array
    {
        return $this->periodRules();
    }

    protected function answer(User $user, array $input): array
    {
        $period = Period::between($input['from'], $input['to']);
        $earned = $this->totals->total($user, $period, CategoryKind::Income);
        $spent = $this->totals->total($user, $period, CategoryKind::Expense);
        $invested = $this->totals->total($user, $period, CategoryKind::Investment);
        $loans = $this->totals->loanPayments($user, $period);
        $lent = $this->totals->lent($user, $period);

        return [
            'from' => $input['from'],
            'to' => $input['to'],
            'earned' => (string) $earned,
            'spent' => (string) $spent,
            'invested' => (string) $invested,
            'paid_on_loans' => (string) $loans,
            'lent_to_people' => (string) $lent,
            'left_over' => (string) $earned->minus($spent)->minus($invested)->minus($loans)->minus($lent),
        ];
    }
}
