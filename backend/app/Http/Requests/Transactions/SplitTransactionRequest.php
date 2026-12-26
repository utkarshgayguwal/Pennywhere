<?php

namespace App\Http\Requests\Transactions;

use App\Rules\OwnCategoryChoice;
use Brick\Math\BigDecimal;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

class SplitTransactionRequest extends FormRequest
{
    /** @return array<string, mixed> One part makes it an ordinary payment again. */
    public function rules(): array
    {
        return [
            'parts' => ['required', 'list', 'max:20'],
            'parts.*.category_id' => ['required', 'integer', 'distinct', new OwnCategoryChoice($this->user()->id)],
            'parts.*.amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'parts.*.category_id.required' => 'Choose a category.',
            'parts.*.category_id.distinct' => 'Choose each category only once.',
            'parts.*.amount.gt' => 'Enter an amount above zero.',
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $sum = $this->parts()->reduce(fn (BigDecimal $sum, BigDecimal $amount) => $sum->plus($amount), BigDecimal::zero());

            if (! $sum->isEqualTo($this->route('transaction')->amount)) {
                $validator->errors()->add('parts', 'The parts must add up to the amount of the payment.');
            }
        }];
    }

    /** @return Collection<int, BigDecimal> category id => amount */
    public function parts(): Collection
    {
        return collect($this->input('parts'))->mapWithKeys(fn (array $part) => [
            (int) $part['category_id'] => BigDecimal::of((string) $part['amount'])->toScale(2),
        ]);
    }
}
