<?php

namespace App\Http\Requests\Recurring;

use App\Enums\Frequency;
use App\Enums\RecurringKind;
use App\Enums\RecurringStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecurringItemRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['sometimes', 'required', Rule::enum(RecurringKind::class)],
            'frequency' => ['sometimes', 'required', Rule::enum(Frequency::class)],
            // Only the app itself makes suggestions.
            'status' => ['sometimes', 'required', Rule::enum(RecurringStatus::class)->except(RecurringStatus::Suggested)],
        ];
    }
}
