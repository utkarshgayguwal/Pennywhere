<?php

namespace App\Http\Requests\Budgets;

use App\Enums\AccountType;
use App\Enums\BudgetPeriod;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveBudgetRequest extends BudgetMonthRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'period' => ['required', Rule::enum(BudgetPeriod::class)],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $category = $this->route('category');

            if ($category->type !== AccountType::Expense || $category->is_system || $category->isArchived()) {
                $validator->errors()->add('category_id', 'Choose one of your spending categories.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount.gt' => 'Enter an amount above zero.'];
    }
}
