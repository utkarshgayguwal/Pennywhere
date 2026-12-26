<?php

namespace App\Services\Categories;

use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    /** @return Collection<int, LedgerAccount> */
    public function listFor(User $user): Collection
    {
        return $user->ledgerAccounts()->categories()->orderBy('name')->get();
    }
}
