<?php

namespace App\Http\Requests\Categories;

use App\Enums\CategoryKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    use ValidatesCategory;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $kind = CategoryKind::tryFrom($this->string('kind')->value());

        return [
            'kind' => ['required', Rule::enum(CategoryKind::class)],
            'name' => ['required', 'string', 'max:100', $this->uniqueName($kind, $this->input('parent_id'))],
            'parent_id' => ['nullable', 'integer', $this->validParent($kind)],
            'colour' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
        ];
    }
}
