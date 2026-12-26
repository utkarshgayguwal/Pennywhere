<?php

namespace App\Http\Requests\Rules;

use App\Enums\RuleOperator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewRuleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'value' => ['required', 'string', 'min:3', 'max:100'],
            'operator' => ['required', Rule::enum(RuleOperator::class)],
        ];
    }
}
