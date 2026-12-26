<?php

namespace App\Services\Categories;

use App\Models\CategorizationRule;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class RuleService
{
    /** @return Collection<int, CategorizationRule> in the order they are tried */
    public function listFor(User $user): Collection
    {
        return $user->categorizationRules()->with('ledgerAccount')->orderBy('priority')->orderBy('id')->get();
    }
}
