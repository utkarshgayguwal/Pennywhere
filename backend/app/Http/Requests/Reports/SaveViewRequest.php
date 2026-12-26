<?php

namespace App\Http\Requests\Reports;

use App\Enums\SavedScreen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveViewRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $names = SavedScreen::tryFrom($this->string('screen')->value())?->filters() ?? [];

        return [
            'screen' => ['required', Rule::enum(SavedScreen::class)],
            'name' => ['required', 'string', 'max:60', Rule::unique('saved_views')->where('user_id', $this->user()->id)],
            'filters' => ['present', 'array:'.implode(',', $names)],
            'filters.*' => ['required', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.unique' => 'You already saved something with this name.'];
    }
}
