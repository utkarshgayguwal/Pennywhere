<?php

namespace App\Rules;

use App\Models\LedgerAccount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Something the user can file a transaction under. */
class OwnCategoryChoice implements ValidationRule
{
    public function __construct(private readonly int $userId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (LedgerAccount::where('user_id', $this->userId)->choices()->whereKey($value)->doesntExist()) {
            $fail('Choose one of your own categories.');
        }
    }
}
