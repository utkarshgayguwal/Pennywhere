<?php

namespace App\Services\Accounts;

use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class BankAccountService
{
    /** @return Collection<int, BankAccount> */
    public function listFor(User $user): Collection
    {
        return $user->bankAccounts()->with('bank')->orderBy('nickname')->get();
    }
}
