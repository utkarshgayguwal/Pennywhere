<?php

namespace App\Http\Requests\Categories;

use App\Models\LedgerAccount;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class MergeCategoryRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var LedgerAccount $category */
        $category = $this->route('category');

        return [
            'into_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail) use ($category): void {
                $valid = $this->user()->ledgerAccounts()
                    ->ofKind($category->categoryKind())
                    ->whereKey($value)
                    ->whereKeyNot($category->id)
                    ->whereNull('archived_at')
                    ->exists();

                if (! $valid) {
                    $fail('Choose another of your own categories of the same kind.');
                }
            }],
        ];
    }
}
