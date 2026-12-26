<?php

namespace App\Http\Requests\Rules;

use App\Enums\RuleOperator;
use App\Rules\OwnCategoryChoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new rule needs a keyword and a category. A change can send only what is different.
 */
class SaveRuleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rule = $this->route('rule');
        $presence = $rule === null ? 'required' : 'sometimes';
        $unique = Rule::unique('categorization_rules', 'value')->where('user_id', $this->user()->id)->ignore($rule);

        return [
            'value' => [$presence, 'required', 'string', 'min:3', 'max:100', $unique],
            'operator' => ['sometimes', 'required', Rule::enum(RuleOperator::class)],
            'category_id' => [$presence, 'required', 'integer', new OwnCategoryChoice($this->user()->id)],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'value.min' => 'Use at least 3 characters, or it will match too much.',
            'value.unique' => 'You already have a rule for this keyword.',
        ];
    }
}
