<?php

namespace App\Http\Requests\Categories;

use App\Enums\CategoryKind;
use App\Models\LedgerAccount;
use Closure;

trait ValidatesCategory
{
    /**
     * Two categories in the same place can't share a name.
     */
    protected function uniqueName(?CategoryKind $kind, mixed $parentId, ?LedgerAccount $ignore = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($kind, $parentId, $ignore): void {
            $taken = $kind !== null && is_string($value) && $this->user()->ledgerAccounts()
                ->ofKind($kind)
                ->where('parent_id', is_numeric($parentId) ? (int) $parentId : null)
                ->where('name', $value)
                ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->id))
                ->exists();

            if ($taken) {
                $fail('You already have a category with this name here.');
            }
        };
    }

    /**
     * A parent must be the user's own top-level category of the same kind, so nesting stays two levels deep.
     */
    protected function validParent(?CategoryKind $kind, ?LedgerAccount $category = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($kind, $category): void {
            $valid = $kind !== null && $this->user()->ledgerAccounts()
                ->ofKind($kind)
                ->whereKey($value)
                ->when($category, fn ($query) => $query->whereKeyNot($category->id))
                ->whereNull('parent_id')
                ->whereNull('archived_at')
                ->where('is_system', false)
                ->exists();

            if (! $valid) {
                $fail('Choose one of your own top-level categories of the same kind.');
            }
        };
    }
}
