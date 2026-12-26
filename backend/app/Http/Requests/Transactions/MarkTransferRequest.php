<?php

namespace App\Http\Requests\Transactions;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkTransferRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists('bank_accounts', 'id')->where('user_id', $this->user()->id)->whereNot('id', $this->route('transaction')->bank_account_id),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['bank_account_id.exists' => 'Choose another one of your own accounts.'];
    }
}
