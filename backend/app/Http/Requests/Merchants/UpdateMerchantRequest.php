<?php

namespace App\Http\Requests\Merchants;

use App\Enums\MerchantKind;
use App\Rules\OwnCategoryChoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMerchantRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'kind' => ['sometimes', 'required', Rule::enum(MerchantKind::class)],
            'category_id' => ['sometimes', 'nullable', 'integer', new OwnCategoryChoice($this->user()->id)],
        ];
    }
}
