<?php

namespace App\Services\Transactions;

use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Filters\Transactions\EntryFilter;
use App\Filters\Transactions\TransactionFilter;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\Reconciliation\EntryGrouper;
use App\Services\Reconciliation\EntryMatcher;
use Brick\Math\BigDecimal;
use Generator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Bank rows that are in the ledger, together with the entries added by hand that belong to none of them.
 */
class TransactionService
{
    public const array RELATIONS = ['bankAccount', 'merchant', 'recurringItem', 'journalEntry.lines.ledgerAccount', 'journalEntry.bankTransactions', 'journalEntry.tags', 'groupedEntries'];

    public function __construct(private readonly EntryMatcher $matcher, private readonly EntryGrouper $grouper) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, BankTransaction|JournalEntry>
     */
    public function listFor(User $user, array $filters): LengthAwarePaginator
    {
        $page = $this->sorted($user, $filters)->paginate(50);

        $ids = fn (int $byHand) => $page->getCollection()->where('by_hand', $byHand)->pluck('id');
        $rows = BankTransaction::with(self::RELATIONS)->findMany($ids(0))->keyBy('id');
        $entries = JournalEntry::with(ManualEntryService::RELATIONS)->findMany($ids(1))->keyBy('id');

        $lookAlikes = $this->matcher->lookAlikes($entries);
        $groups = collect($this->grouper->suggestions($user, $entries->filter(fn (JournalEntry $entry) => $entry->bankTransactions->isEmpty())->values()));
        $entries->each(fn (JournalEntry $entry) => $entry
            ->setRelation('lookAlikes', $lookAlikes[$entry->id] ?? new Collection)
            ->setRelation('group', $groups->first(fn (array $group) => $group['entries']->contains($entry))));

        return $page->through(fn (object $item) => $item->by_hand ? $entries[$item->id] : $rows[$item->id]);
    }

    /**
     * The whole list without pages, for a file. Loaded in parts, so that a long one needs little memory.
     *
     * @param  array<string, mixed>  $filters
     * @return Generator<int, BankTransaction|JournalEntry>
     */
    public function allFor(User $user, array $filters): Generator
    {
        foreach ($this->sorted($user, $filters)->get(['id', 'by_hand'])->chunk(500) as $items) {
            $rows = BankTransaction::with([...self::RELATIONS, 'journalEntry.lines.ledgerAccount.parent'])->findMany($items->where('by_hand', 0)->pluck('id'))->keyBy('id');
            $entries = JournalEntry::with([...ManualEntryService::RELATIONS, 'lines.ledgerAccount.parent'])->findMany($items->where('by_hand', 1)->pluck('id'))->keyBy('id');

            foreach ($items as $item) {
                yield $item->by_hand ? $entries[$item->id] : $rows[$item->id];
            }
        }
    }

    /** @param array<string, mixed> $filters */
    public function countFor(User $user, array $filters): int
    {
        return $this->query($user, $filters)->count();
    }

    /**
     * Money in and out over all pages of a list. Of a split payment, only the parts in the category that is asked for.
     *
     * @param  array<string, mixed>  $filters
     * @return array{money_in: string, money_out: string}
     */
    public function totalsFor(User $user, array $filters): array
    {
        $sums = $this->query($user, $filters)
            ->groupBy('direction')
            ->selectRaw('direction, SUM(counted) AS total')
            ->pluck('total', 'direction');
        $total = fn (Direction $direction) => (string) BigDecimal::of($sums[$direction->value] ?? 0)->toScale(2);

        return ['money_in' => $total(Direction::In), 'money_out' => $total(Direction::Out)];
    }

    /** @param array<string, mixed> $filters */
    private function sorted(User $user, array $filters): Builder
    {
        $sort = $filters['sort'] ?? '-date';
        $order = str_starts_with($sort, '-') ? 'desc' : 'asc';

        return $this->query($user, $filters)
            ->orderBy(ltrim($sort, '-') === 'amount' ? 'amount' : 'day', $order)
            ->orderBy('by_hand', $order)
            ->orderBy('id', $order);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function query(User $user, array $filters): Builder
    {
        $filter = new TransactionFilter($filters);
        $rows = $filter
            ->apply(BankTransaction::query()->where('user_id', $user->id)->whereNotNull('journal_entry_id'))
            ->selectRaw('id, 0 AS by_hand, transaction_date AS day, direction, amount')
            ->selectSub($filter->wantedAmount() ?? 'amount', 'counted');

        $entries = (new EntryFilter($filters))
            ->apply(JournalEntry::query()
                ->join('journal_lines AS own', fn (JoinClause $join) => $join
                    ->on('own.journal_entry_id', '=', 'journal_entries.id')
                    ->on('own.ledger_account_id', '=', 'journal_entries.own_account_id'))
                ->where('journal_entries.user_id', $user->id)
                ->where('source', EntrySource::Manual)
                ->whereDoesntHave('bankTransactions'))
            ->selectRaw("journal_entries.id, 1 AS by_hand, entry_date AS day, CASE WHEN own.credit > 0 THEN 'out' ELSE 'in' END AS direction, own.debit + own.credit AS amount, own.debit + own.credit AS counted");

        return DB::query()->fromSub($rows->toBase()->unionAll($entries->toBase()), 'transactions');
    }
}
