<?php

namespace App\Http\Requests\Categories;

use App\Models\LedgerAccount;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    use ValidatesCategory;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var LedgerAccount $category */
        $category = $this->route('category');
        $kind = $category->categoryKind();
        $parentId = $this->has('parent_id') ? $this->input('parent_id') : $category->parent_id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:100', $this->uniqueName($kind, $parentId, $category)],
            'parent_id' => ['sometimes', 'nullable', 'integer', $this->validParent($kind, $category), $this->canBeNested($category)],
            'colour' => ['sometimes', 'nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    private function canBeNested(LedgerAccount $category): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($category): void {
            if ($category->is_system) {
                $fail('This category must stay at the top level.');
            } elseif ($category->children()->exists()) {
                $fail('A category with sub-categories must stay at the top level.');
            }
        };
    }
}
