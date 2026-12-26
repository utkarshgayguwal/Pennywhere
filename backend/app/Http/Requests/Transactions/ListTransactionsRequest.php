<?php

namespace App\Http\Requests\Transactions;

use App\Enums\CategoryKind;
use App\Enums\Direction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListTransactionsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $amount = ['nullable', 'decimal:0,2', 'min:0', 'max:9999999999999'];

        return [
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'account_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'merchant_id' => ['nullable', 'integer'],
            'tag_id' => ['nullable', 'integer'],
            'kind' => ['nullable', Rule::enum(CategoryKind::class)],
            'by_hand' => ['nullable', 'boolean'],
            'transfers' => ['nullable', 'boolean'],
            'needs_review' => ['nullable', 'boolean'],
            'direction' => ['nullable', Rule::enum(Direction::class)],
            'min_amount' => $amount,
            'max_amount' => $amount,
            'sort' => ['nullable', Rule::in(['date', '-date', 'amount', '-amount'])],
        ];
    }
}
