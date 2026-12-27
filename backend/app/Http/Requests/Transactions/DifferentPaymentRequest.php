<?php

namespace App\Http\Requests\Transactions;

use App\Enums\EntrySource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DifferentPaymentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'entry_ids' => ['required', 'list', 'max:50'],
            'entry_ids.*' => ['required', 'integer', 'distinct', Rule::exists('journal_entries', 'id')->where('user_id', $this->user()->id)->where('source', EntrySource::Manual->value)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['entry_ids.*.exists' => 'This entry is not there any more. Load the page again.'];
    }
}
