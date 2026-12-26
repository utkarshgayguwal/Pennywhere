<?php

namespace App\Http\Requests\Recurring;

use App\Enums\Frequency;
use App\Enums\RecurringKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecurringItemRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'transaction_id' => ['required', 'integer'],
            'kind' => ['sometimes', 'required', Rule::enum(RecurringKind::class)],
            'frequency' => ['required', Rule::enum(Frequency::class)],
        ];
    }
}
