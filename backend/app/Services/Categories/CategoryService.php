<?php

namespace App\Services\Categories;

use App\Enums\CategoryKind;
use App\Exceptions\ConflictException;
use App\Models\BankTransaction;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    /** @return Collection<int, LedgerAccount> */
    public function listFor(User $user): Collection
    {
        return $user->ledgerAccounts()->categories()->orderBy('name')->get();
    }

    /** @return Collection<int, LedgerAccount> */
    public function choicesFor(User $user): Collection
    {
        return $user->ledgerAccounts()->choices()->orderBy('name')->get();
    }

    /** @param array<string, mixed> $data */
    public function create(User $user, array $data): LedgerAccount
    {
        $kind = CategoryKind::from($data['kind']);

        return $user->ledgerAccounts()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'colour' => $data['colour'] ?? null,
            'icon' => $data['icon'] ?? null,
            'type' => $kind->type(),
            'subtype' => $kind->subtype(),
        ]);
    }

    /** @param array<string, mixed> $data */
    public function update(LedgerAccount $category, array $data): LedgerAccount
    {
        $category->update($data);

        return $category;
    }

    /**
     * Hides a category, and its sub-categories, from pickers. Old records keep it.
     */
    public function archive(LedgerAccount $category): LedgerAccount
    {
        $this->ensureNotSystem($category);

        DB::transaction(function () use ($category): void {
            $category->update(['archived_at' => now()]);
            $category->children()->whereNull('archived_at')->update(['archived_at' => now()]);
        });

        return $category;
    }

    /**
     * Brings back a category, and the parent it sits under.
     */
    public function restore(LedgerAccount $category): LedgerAccount
    {
        DB::transaction(function () use ($category): void {
            $category->update(['archived_at' => null]);
            $category->parent?->update(['archived_at' => null]);
        });

        return $category;
    }

    public function delete(LedgerAccount $category): void
    {
        $this->ensureNotSystem($category);

        if ($category->children()->exists()) {
            throw new ConflictException('Move or delete its sub-categories first, or archive it instead.');
        }

        if ($category->journalLines()->exists() || BankTransaction::where('ledger_account_id', $category->id)->exists()) {
            throw new ConflictException('Transactions use this category, so archive it instead.');
        }

        $category->delete();
    }

    private function ensureNotSystem(LedgerAccount $category): void
    {
        if ($category->is_system) {
            throw new ConflictException("The app needs “{$category->name}”, so it can only be renamed or recoloured.");
        }
    }
}
