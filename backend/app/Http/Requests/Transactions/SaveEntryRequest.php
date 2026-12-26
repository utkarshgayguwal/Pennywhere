<?php

namespace App\Http\Requests\Transactions;

use App\Enums\Direction;
use App\Rules\OwnCategoryChoice;
use App\Rules\OwnMoneyAccount;
use App\Services\Reports\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEntryRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::enum(Direction::class)],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.Period::today()->toDateString()],
            'description' => ['required', 'string', 'max:200'],
            'account_id' => ['required', 'integer', new OwnMoneyAccount($this->user()->id)],
            'category_id' => ['required', 'integer', 'different:account_id', new OwnCategoryChoice($this->user()->id)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.gt' => 'Enter an amount above zero.',
            'date.before_or_equal' => 'This day is still to come.',
            'category_id.different' => 'The money can’t come from and go to the same place.',
        ];
    }
}
