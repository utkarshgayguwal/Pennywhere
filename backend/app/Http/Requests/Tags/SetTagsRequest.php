<?php

namespace App\Http\Requests\Tags;

use Illuminate\Foundation\Http\FormRequest;

class SetTagsRequest extends FormRequest
{
    /** @return array<string, mixed> No tags means that the payment loses those it has. */
    public function rules(): array
    {
        return [
            'tags' => ['present', 'list', 'max:20'],
            'tags.*' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tags.*.max' => 'A tag can have at most 50 letters.',
            'tags.*.distinct' => 'This tag is there already.',
        ];
    }
}
