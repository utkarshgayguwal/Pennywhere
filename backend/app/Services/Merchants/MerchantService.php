<?php

namespace App\Services\Merchants;

use App\Models\Merchant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class MerchantService
{
    /** @return LengthAwarePaginator<int, Merchant> */
    public function listFor(User $user, ?string $search): LengthAwarePaginator
    {
        $like = '%'.addcslashes($search ?? '', '%_\\').'%';

        return $user->merchants()
            ->with('defaultCategory', 'aliases')
            ->withCount('transactions')
            ->when($search !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', $like)
                ->orWhereHas('aliases', fn (Builder $query) => $query->whereLike('pattern', $like))))
            ->orderByDesc('transactions_count')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(50);
    }
}
