<?php

namespace App\Http\Requests\Tags;

class AddTagsRequest extends SetTagsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tags' => ['required', 'list', 'max:20'],
            'ids' => ['required', 'list', 'max:50'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ];
    }
}
