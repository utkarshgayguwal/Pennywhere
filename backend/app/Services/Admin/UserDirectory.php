<?php

namespace App\Services\Admin;

use App\Enums\ImportStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * What an admin may always know about users: who they are and how much they use the app. Never add money,
 * bank names or anything from a statement here.
 */
class UserDirectory
{
    /** @return LengthAwarePaginator<int, User> newest first */
    public function list(?string $search): LengthAwarePaginator
    {
        $like = '%'.addcslashes($search ?? '', '%_\\').'%';
        $confirmed = fn (Builder $query) => $query->where('status', ImportStatus::Confirmed);

        return User::query()
            ->select(['id', 'name', 'email', 'status', 'created_at', 'last_login_at'])
            ->with('roles')
            ->withCount(['bankAccounts', 'statementImports' => $confirmed, 'importFailures'])
            ->withMax(['statementImports' => $confirmed], 'created_at')
            ->when($search !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', $like)
                ->orWhereLike('email', $like)))
            ->orderByDesc('id')
            ->paginate(50);
    }
}
