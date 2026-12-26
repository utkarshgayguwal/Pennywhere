<?php

namespace App\Http\Requests\Accounts;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBankAccountRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $presence = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'bank_id' => [$presence, 'integer', Rule::exists('banks', 'id')->where('is_active', true)],
            'nickname' => [$presence, 'string', 'max:100'],
            'account_number' => ['sometimes', 'nullable', 'string', 'regex:/^\d{6,20}$/'],
            // Sent as text, never as a JSON number, so it is never turned into a float.
            'opening_balance' => ['sometimes', 'string', 'regex:/^-?\d{1,13}(\.\d{1,2})?$/'],
            'opening_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'account_number.regex' => 'Enter 6 to 20 digits, without spaces.',
            'opening_balance.regex' => 'Enter an amount such as 1500 or 1500.50.',
        ];
    }
}
