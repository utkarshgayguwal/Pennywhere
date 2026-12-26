<?php

namespace App\Services\Categories;

use App\Enums\AuditAction;
use App\Enums\CategoryKind;
use App\Exceptions\ConflictException;
use App\Models\BankTransaction;
use App\Models\CategorizationRule;
use App\Models\Goal;
use App\Models\GroupedEntry;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\User;
use App\Services\Budgets\BudgetService;
use App\Services\Goals\GoalService;
use App\Services\Ledger\MonthLock;
use App\Services\NetWorth\NetWorthService;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    public function __construct(
        private readonly MonthLock $lock,
        private readonly BudgetService $budgets,
        private readonly NetWorthService $netWorth,
        private readonly GoalService $goals,
    ) {}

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
        $this->ensureNoChildren($category);

        if ($category->journalLines()->exists() || BankTransaction::where('ledger_account_id', $category->id)->exists() || GroupedEntry::where('ledger_account_id', $category->id)->exists()) {
            throw new ConflictException('Transactions use this category, so archive it instead.');
        }

        if ($category->valuations()->exists()) {
            throw new ConflictException('This is part of your net worth, so archive it instead.');
        }

        if (Goal::where('ledger_account_id', $category->id)->exists()) {
            throw new ConflictException('A savings goal uses this, so archive it instead.');
        }

        $category->delete();
    }

    /**
     * Moves everything filed under one category to another and removes the first. Both are of the same
     * kind, so amounts only change their label and the books still balance.
     */
    public function merge(LedgerAccount $category, LedgerAccount $into): LedgerAccount
    {
        $this->ensureNotSystem($category);
        $this->ensureNoChildren($category);

        DB::transaction(function () use ($category, $into): void {
            $moved = ['ledger_account_id' => $into->id];
            $dates = JournalEntry::whereRelation('lines', 'ledger_account_id', $category->id)->distinct()->pluck('entry_date')->all();

            $this->lock->ensureOpen($category->user_id, $dates);
            $this->lock->record($category->user_id, $dates, AuditAction::CategoriesMerged, $into, ['from' => $category->name, 'to' => $into->name]);

            $this->netWorth->merge($category, $into);
            $this->goals->merge($category, $into);
            $this->joinParts($category, $into);
            $category->journalLines()->update($moved);
            BankTransaction::where('ledger_account_id', $category->id)->update($moved);
            GroupedEntry::where('ledger_account_id', $category->id)->update($moved);
            CategorizationRule::where('ledger_account_id', $category->id)->update($moved);
            Merchant::where('default_ledger_account_id', $category->id)->update(['default_ledger_account_id' => $into->id]);

            $this->budgets->merge($category, $into);

            $category->delete();
        });

        return $into;
    }

    /** A payment split between the two gets one part for both. */
    private function joinParts(LedgerAccount $category, LedgerAccount $into): void
    {
        $split = fn (LedgerAccount $account) => $account->journalLines()->whereHas('journalEntry', fn (Builder $entry) => $entry->has('lines', '>', 2))->get();
        $kept = $split($into)->keyBy('journal_entry_id');

        foreach ($split($category) as $line) {
            $other = $kept[$line->journal_entry_id] ?? null;

            if ($other !== null) {
                $other->update([
                    'debit' => (string) BigDecimal::of($other->debit)->plus($line->debit),
                    'credit' => (string) BigDecimal::of($other->credit)->plus($line->credit),
                ]);
                $line->delete();
            }
        }
    }

    private function ensureNoChildren(LedgerAccount $category): void
    {
        if ($category->children()->exists()) {
            throw new ConflictException('Move its sub-categories somewhere else first.');
        }
    }

    private function ensureNotSystem(LedgerAccount $category): void
    {
        if ($category->is_system) {
            throw new ConflictException("The app needs “{$category->name}”, so it can only be renamed or recoloured.");
        }
    }
}
