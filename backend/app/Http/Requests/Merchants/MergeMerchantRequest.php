<?php

namespace App\Http\Requests\Merchants;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeMerchantRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'into_id' => ['required', 'integer', Rule::notIn([$this->route('merchant')->id]), Rule::exists('merchants', 'id')->where('user_id', $this->user()->id)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['into_id.*' => 'Choose another of your own shops or people.'];
    }
}
