<?php

namespace App\Rules;

use App\Models\LedgerAccount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Something the user can pay from or receive money in, such as cash, a card or one of their bank accounts. */
class OwnMoneyAccount implements ValidationRule
{
    public function __construct(private readonly int $userId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (LedgerAccount::where('user_id', $this->userId)->holdingMoney()->whereKey($value)->doesntExist()) {
            $fail('Choose cash, a card or one of your own accounts.');
        }
    }
}
