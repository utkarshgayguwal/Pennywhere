<?php

namespace App\Services\Questions;

use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Finds the user's own categories, tags, shops and people in a question.
 */
class NameFinder
{
    /** Stands where a name was, so that the words around it do not run together. */
    public const string TAKEN = '|';

    /**
     * Names that are written in full. A longer name wins over a shorter one inside it.
     *
     * @param  list<string>  $words
     * @param  callable(string): bool  $isReserved  words of the question itself, such as "top", which are no names
     * @return array{list<list<Subject>>, list<string>} for each name everything that has it, and the words that are left
     */
    public function find(User $user, array $words, callable $isReserved): array
    {
        $byName = $this->names($user)
            ->reject(fn (array $name) => array_all($name['words'], $isReserved))
            ->groupBy(fn (array $name) => implode(' ', $name['stems']));
        $longest = (int) $byName->max(fn (Collection $names) => count($names[0]['stems']));
        $stems = Words::stems($words);
        $found = $left = [];

        for ($i = 0; $i < count($words); $i++) {
            for ($length = min($longest, count($words) - $i); $length > 0; $length--) {
                $names = $byName->get(implode(' ', array_slice($stems, $i, $length)));

                if ($names !== null) {
                    $found[] = $this->likeliest($names->pluck('subject'), $words[$i - 1] ?? '');
                    $left[] = self::TAKEN;
                    $i += $length - 1;

                    continue 2;
                }
            }

            $left[] = $words[$i];
        }

        return [$found, $left];
    }

    /**
     * Names that have all these words somewhere in them, for "Rahul" when the bank wrote "Rahul Sample".
     *
     * @param  list<string>  $words
     * @return Collection<int, Subject>
     */
    public function containing(User $user, array $words): Collection
    {
        $stems = Words::stems($words);

        return $this->names($user)
            ->filter(fn (array $name) => array_diff($stems, $name['stems']) === [])
            ->pluck('subject')
            ->unique(fn (Subject $subject) => "{$subject->filter} {$subject->value}")
            ->values();
    }

    /**
     * One name can be a category and a shop. After "to", "from" or "at" it is the shop. Under two categories,
     * the top-level one is meant.
     *
     * @param  Collection<int, Subject>  $subjects
     * @return list<Subject> more than one when there is no telling
     */
    private function likeliest(Collection $subjects, string $wordBefore): array
    {
        $order = in_array($wordBefore, ['to', 'from', 'at'], true) ? ['merchant_id', 'category_id', 'tag_id'] : ['category_id', 'tag_id', 'merchant_id'];
        $subjects = $subjects->unique(fn (Subject $subject) => "{$subject->filter} {$subject->value}")->groupBy('filter');
        $subjects = collect($order)->map(fn (string $filter) => $subjects->get($filter))->filter()->first();
        $top = $subjects->filter(fn (Subject $subject) => $subject->isTopLevel);

        return ($top->count() === 1 ? $top : $subjects)->values()->all();
    }

    /** @return Collection<int, array{subject: Subject, words: list<string>, stems: list<string>}> */
    private function names(User $user): Collection
    {
        $categories = $user->ledgerAccounts()->categories()->with('parent')->get()->flatMap(function (LedgerAccount $category): array {
            $subject = Subject::category($category->id, $category->fullName(), $category->categoryKind(), $category->parent_id === null);

            return array_map(fn (string $name) => [$name, $subject], array_unique([$category->name, $category->fullName()]));
        });
        $tags = $user->tags()->get()->map(fn (Tag $tag) => [$tag->name, Subject::tag($tag->id, $tag->name)]);
        $merchants = $user->merchants()->get(['id', 'name'])->map(fn (Merchant $merchant) => [$merchant->name, Subject::merchant($merchant->id, $merchant->name)]);

        return $categories->concat($tags)->concat($merchants)
            ->map(function (array $item): array {
                $words = Words::of($item[0]);

                return ['subject' => $item[1], 'words' => $words, 'stems' => Words::stems($words)];
            })
            ->filter(fn (array $name) => $name['words'] !== [])
            ->values();
    }
}
