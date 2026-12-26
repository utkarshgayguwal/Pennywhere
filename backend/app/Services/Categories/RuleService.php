<?php

namespace App\Services\Categories;

use App\Models\CategorizationRule;
use App\Models\User;
use App\Services\Imports\PreviewCategorizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class RuleService
{
    public function __construct(private readonly PreviewCategorizer $previews) {}

    /** @return Collection<int, CategorizationRule> in the order they are tried */
    public function listFor(User $user): Collection
    {
        return $user->categorizationRules()->with('ledgerAccount')->orderBy('priority')->orderBy('id')->get();
    }

    /**
     * Adds a rule in front of the others, because the user's newest wish should win.
     *
     * @param  array{value: string, category_id: int, operator?: string, is_active?: bool}  $data
     */
    public function create(User $user, array $data): CategorizationRule
    {
        return DB::transaction(function () use ($user, $data): CategorizationRule {
            $rule = $user->categorizationRules()->create([
                ...$this->columns($data),
                'priority' => $this->makeRoomInFront($user->id),
            ]);
            $this->previews->refresh($user->id);

            return $rule->refresh()->load('ledgerAccount');
        });
    }

    /** @param array<string, mixed> $data */
    public function update(CategorizationRule $rule, array $data): CategorizationRule
    {
        DB::transaction(function () use ($rule, $data): void {
            $rule->update($this->columns($data));
            $this->previews->refresh($rule->user_id);
        });

        return $rule->load('ledgerAccount');
    }

    /** The first rule that matches wins, so this one now beats all others. */
    public function moveToFront(CategorizationRule $rule): CategorizationRule
    {
        DB::transaction(function () use ($rule): void {
            $rule->update(['priority' => $this->makeRoomInFront($rule->user_id)]);
            $this->previews->refresh($rule->user_id);
        });

        return $rule->load('ledgerAccount');
    }

    public function delete(CategorizationRule $rule): void
    {
        DB::transaction(function () use ($rule): void {
            $rule->delete();
            $this->previews->refresh($rule->user_id);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function columns(array $data): array
    {
        $columns = Arr::only($data, ['value', 'operator', 'is_active']);

        return isset($data['category_id']) ? [...$columns, 'ledger_account_id' => $data['category_id']] : $columns;
    }

    /** Moves every rule back one place and returns the free first place. */
    private function makeRoomInFront(int $userId): int
    {
        CategorizationRule::where('user_id', $userId)->increment('priority');

        return 0;
    }
}
