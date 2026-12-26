<?php

namespace App\Http\Requests\Imports;

use App\Rules\OwnCategoryChoice;
use Illuminate\Foundation\Http\FormRequest;

class UpdateImportTransactionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', new OwnCategoryChoice($this->user()->id)],
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
