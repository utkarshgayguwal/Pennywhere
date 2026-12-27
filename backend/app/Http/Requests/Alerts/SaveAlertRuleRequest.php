<?php

namespace App\Http\Requests\Alerts;

use Illuminate\Foundation\Http\FormRequest;

class SaveAlertRuleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean'], 'limit' => $this->route('type')->limitRules()];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'limit.required' => 'Enter a number.',
            'limit.decimal' => 'Enter an amount, such as 500 or 500.50.',
            'limit.gt' => 'Enter an amount above zero.',
            'limit.gte' => 'Enter zero or more.',
            'limit.integer' => 'Enter a whole number.',
            'limit.between' => 'Enter a number from :min to :max.',
        ];
    }
}
