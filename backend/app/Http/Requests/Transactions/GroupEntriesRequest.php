<?php

namespace App\Http\Requests\Transactions;

use Illuminate\Foundation\Http\FormRequest;

class GroupEntriesRequest extends FormRequest
{
    /** @return array<string, mixed> The grouper itself only finds entries of the same user. */
    public function rules(): array
    {
        return [
            'entry_ids' => ['required', 'list', 'min:2', 'max:50'],
            'entry_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['entry_ids.*' => 'Choose at least two entries.'];
    }
}
