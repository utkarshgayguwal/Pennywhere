<?php

namespace App\Http\Requests\Budgets;

use App\Services\Reports\Period;
use Illuminate\Foundation\Http\FormRequest;

class BudgetMonthRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['month' => ['required', 'date_format:Y-m', 'after_or_equal:2000-01', 'before_or_equal:'.Period::today()->format('Y-m')]];
    }

    public function month(): Period
    {
        return Period::month($this->validated('month'));
    }
}
