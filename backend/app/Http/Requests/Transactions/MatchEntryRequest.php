<?php

namespace App\Http\Requests\Transactions;

use Illuminate\Foundation\Http\FormRequest;

class MatchEntryRequest extends FormRequest
{
    /** @return array<string, mixed> The matcher itself only finds rows of the same user. */
    public function rules(): array
    {
        return ['transaction_id' => ['required', 'integer']];
    }
}
