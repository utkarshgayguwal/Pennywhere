<?php

namespace App\Http\Requests\Loans;

use App\Services\Loans\LoanSchedule;
use App\Services\Reports\Period;
use Brick\Math\BigDecimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveLoanRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'owed_amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'owed_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Period::today()->toDateString()],
            'yearly_rate' => ['required', 'decimal:0,3', 'gte:0', 'max:100'],
            'emi' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'emi_day' => ['required', 'integer', 'between:1,31'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'owed_amount.gt' => 'Enter an amount above zero.',
            'emi.gt' => 'Enter an amount above zero.',
            'owed_on.before_or_equal' => 'Choose today or an earlier day.',
            'yearly_rate.*' => 'Enter the yearly interest in percent, such as 8.5.',
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(LoanSchedule $schedule): array
    {
        return [function (Validator $validator) use ($schedule): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $owed = BigDecimal::of((string) $this->input('owed_amount'))->toScale(2);
            $rate = (string) $this->input('yearly_rate');

            if ($schedule->payBack($owed, $rate, BigDecimal::of((string) $this->input('emi')), Period::today(), (int) $this->input('emi_day')) === null) {
                // Commas as in 14,16,667.00.
                $interest = preg_replace('/\B(?=(\d{2})*\d{3}\.)/', ',', (string) $schedule->interest($owed, $rate));
                $validator->errors()->add('emi', "This would not pay the loan back within 50 years. The interest alone is ₹{$interest} in the first month.");
            }
        }];
    }
}
