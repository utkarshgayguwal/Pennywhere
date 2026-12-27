<?php

namespace App\Http\Requests\NetWorth;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Services\Reports\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SetValueRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'decimal:0,2', 'gte:0', 'max:9999999999999'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Period::today()->toDateString()],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $account = $this->route('account');

            if (! in_array($account->type, [AccountType::Asset, AccountType::Liability], true) || in_array($account->subtype, [AccountSubtype::Bank, AccountSubtype::Person], true)) {
                $validator->errors()->add('account_id', 'Only something you own or owe can get a value. A bank account follows its statements, and a person follows your payments.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.gte' => 'Enter zero or more. For a loan, enter what you still owe.',
            'date.before_or_equal' => 'Choose today or an earlier day.',
        ];
    }
}
