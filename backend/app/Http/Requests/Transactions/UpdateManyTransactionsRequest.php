<?php

namespace App\Http\Requests\Transactions;

use App\Rules\OwnCategoryChoice;
use Illuminate\Foundation\Http\FormRequest;

class UpdateManyTransactionsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'max:50'],
            'ids.*' => ['required', 'integer', 'distinct'],
            'category_id' => ['required', 'integer', new OwnCategoryChoice($this->user()->id)],
        ];
    }
}
