<?php

namespace App\Services\Tags;

use App\Enums\CategoryKind;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Tag;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

/**
 * Tags belong to the ledger entry, so both bank rows of a transfer share them. They move no money, so a closed month allows them.
 */
class TagService
{
    /** @return list<array{id: int, name: string, spent: string, count: int, from: ?string, to: ?string, categories: list<array{name: string, amount: string}>}> the latest payment first */
    public function listFor(User $user): array
    {
        $tags = $user->tags()
            ->withCount('journalEntries')
            ->withMin('journalEntries', 'entry_date')
            ->withMax('journalEntries', 'entry_date')
            ->orderByDesc('journal_entries_max_entry_date')
            ->orderBy('name')
            ->get();
        $spending = $this->spending($user);

        return $tags->map(function (Tag $tag) use ($spending): array {
            $categories = $spending->get($tag->id, collect())->sort(fn (object $a, object $b) => $b->amount->compareTo($a->amount))->values();

            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'spent' => (string) $categories->reduce(fn (BigDecimal $sum, object $category) => $sum->plus($category->amount), BigDecimal::of('0.00')),
                'count' => $tag->journal_entries_count,
                'from' => $tag->journal_entries_min_entry_date,
                'to' => $tag->journal_entries_max_entry_date,
                'categories' => $categories->map(fn (object $category) => ['name' => $category->name, 'amount' => (string) $category->amount])->all(),
            ];
        })->all();
    }

    /**
     * Gives a payment exactly these tags. New names become new tags.
     *
     * @param  list<string>  $names
     */
    public function setOnTransaction(BankTransaction $transaction, array $names): void
    {
        DB::transaction(function () use ($transaction, $names): void {
            $ids = $this->idsOf($transaction->user_id, $names);
            $this->entriesOf($transaction)->each(fn (JournalEntry $entry) => $entry->tags()->sync($ids));
        });
    }

    /** @param list<string> $names */
    public function setOnEntry(JournalEntry $entry, array $names): void
    {
        DB::transaction(fn () => $entry->tags()->sync($this->idsOf($entry->user_id, $names)));
    }

    /**
     * Adds tags to many payments and keeps those they have.
     *
     * @param  list<int>  $ids
     * @param  list<string>  $names
     */
    public function addToMany(User $user, array $ids, array $names): int
    {
        return DB::transaction(function () use ($user, $ids, $names): int {
            $transactions = BankTransaction::where('user_id', $user->id)->whereNotNull('journal_entry_id')->findOrFail($ids);
            $tagIds = $this->idsOf($user->id, $names);

            foreach ($transactions as $transaction) {
                $this->entriesOf($transaction)->each(fn (JournalEntry $entry) => $entry->tags()->syncWithoutDetaching($tagIds));
            }

            return $transactions->count();
        });
    }

    /** @return Collection<int, JournalEntry> of the payment and its refunds, so that money that came back is taken off the tag too */
    private function entriesOf(BankTransaction $transaction): Collection
    {
        return JournalEntry::findMany([$transaction->journal_entry_id, ...$transaction->refunds()->pluck('journal_entry_id')]);
    }

    /**
     * @param  list<string>  $names
     * @return list<int>
     */
    private function idsOf(int $userId, array $names): array
    {
        // The database compares names without looking at capitals, so "goa trip" finds "Goa trip".
        return array_map(fn (string $name) => Tag::firstOrCreate(['user_id' => $userId, 'name' => $name])->id, $names);
    }

    /** @return BaseCollection<int, BaseCollection<int, object{name: string, amount: BigDecimal}>> tag id => top-level spending categories */
    private function spending(User $user): BaseCollection
    {
        return JournalLine::query()
            ->join('journal_entry_tag', 'journal_entry_tag.journal_entry_id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->leftJoin('ledger_accounts AS parents', 'parents.id', '=', 'ledger_accounts.parent_id')
            ->where('journal_lines.user_id', $user->id)
            ->where('ledger_accounts.type', CategoryKind::Expense->type())
            ->groupByRaw('journal_entry_tag.tag_id, COALESCE(parents.id, ledger_accounts.id), COALESCE(parents.name, ledger_accounts.name)')
            ->selectRaw('journal_entry_tag.tag_id, COALESCE(parents.name, ledger_accounts.name) AS name, SUM(journal_lines.debit - journal_lines.credit) AS amount')
            ->toBase()
            ->get()
            ->each(fn (object $row) => $row->amount = BigDecimal::of($row->amount)->toScale(2))
            ->reject(fn (object $row) => $row->amount->isZero())
            ->groupBy('tag_id');
    }
}
