<?php

namespace App\Http\Requests\Goals;

use App\Services\Reports\Period;
use Illuminate\Foundation\Http\FormRequest;

class SetAsideRequest extends FormRequest
{
    /** @return array<string, mixed> An amount below zero is taken out. */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'decimal:0,2', 'not_in:0,0.0,0.00', 'min:-9999999999999', 'max:9999999999999'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Period::today()->toDateString()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['amount.not_in' => 'Enter an amount above zero.', 'date.before_or_equal' => 'Choose today or an earlier day.'];
    }
}
