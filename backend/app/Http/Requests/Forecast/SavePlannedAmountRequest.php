<?php

namespace App\Http\Requests\Forecast;

use App\Enums\Direction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePlannedAmountRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'direction' => ['required', Rule::enum(Direction::class)],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'month' => ['required', 'date_format:Y-m', 'after_or_equal:2000-01', 'before_or_equal:2099-12'],
            'is_monthly' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount.gt' => 'Enter an amount above zero.'];
    }

    /** @return array<string, mixed> for the table, which keeps the first day of the month */
    public function plan(): array
    {
        return [...$this->validated(), 'month' => $this->validated('month').'-01'];
    }
}
