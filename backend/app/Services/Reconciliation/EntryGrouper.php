<?php

namespace App\Services\Reconciliation;

use App\Enums\AuditAction;
use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Exceptions\ConflictException;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\StatementImport;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use App\Services\Ledger\MonthLock;
use App\Services\Ledger\OpeningBalanceService;
use App\Services\Transactions\ManualEntryService;
use App\Services\Transactions\RecategorizeService;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Several entries added by hand that the bank shows as one payment, such as vegetables and milk paid together at a shop.
 * The bank row then counts once, split between their categories. The app only suggests, and the user decides.
 */
class EntryGrouper
{
    /** With more entries than this near one row, some of them add up to it by chance. */
    private const int MAX_TO_SUGGEST = 10;

    public function __construct(
        private readonly NearbyRows $nearby,
        private readonly DifferentPayments $different,
        private readonly RecategorizeService $categories,
        private readonly LedgerService $ledger,
        private readonly OpeningBalanceService $openingBalances,
        private readonly MonthLock $lock,
    ) {}

    /**
     * Entries that add up to a bank row of their own account, when there is only one way to do so. Not those that the
     * user said are different payments.
     *
     * @param  Collection<int, JournalEntry>|null  $about  only sets with one of these. Null for all entries of the user.
     * @return list<array{row: BankTransaction, entries: Collection<int, JournalEntry>}>
     */
    public function suggestions(User $user, ?Collection $about = null): array
    {
        $groups = [];
        $near = $this->near($user, $about);
        $different = $this->different->of(new Collection(array_merge(...array_map(fn (array $choice) => $choice['entries']->all(), $near))));

        foreach ($near as ['row' => $row, 'entries' => $entries]) {
            $own = $entries->filter(fn (JournalEntry $entry) => $this->nearby->isSameAccount($entry, $row))->values();
            $sets = $own->count() > self::MAX_TO_SUGGEST ? [] : array_values(array_filter(
                $this->setsOf($own, $row->amount),
                fn (Collection $set) => ! $set->every(fn (JournalEntry $entry) => in_array($row->id, $different[$entry->id] ?? [], true)),
            ));

            if (count($sets) === 1 && ($about === null || $sets[0]->intersect($about)->isNotEmpty())) {
                $groups[] = ['row' => $row, 'entries' => $sets[0]];
            }
        }

        return $groups;
    }

    /**
     * Bank rows this entry can be a part of, each with all the entries to choose from.
     *
     * @return list<array{row: BankTransaction, entries: Collection<int, JournalEntry>}>
     */
    public function choicesFor(JournalEntry $entry): array
    {
        $entry->loadMissing('user', 'lines');

        return array_values(array_filter(
            $this->near($entry->user, new Collection([$entry])),
            fn (array $choice) => $choice['entries']->contains($entry) && $this->sum($choice['entries'])->isGreaterThanOrEqualTo($choice['row']->amount),
        ));
    }

    /** @return list<int> the ids of entries added by hand that add up to rows of this statement */
    public function idsIn(StatementImport $import): array
    {
        return collect($this->suggestions($import->bankAccount->user))
            ->filter(fn (array $group) => $group['row']->statement_import_id === $import->id)
            ->flatMap(fn (array $group) => $group['entries']->modelKeys())
            ->unique()
            ->values()
            ->all();
    }

    /** @param list<int> $entryIds */
    public function group(BankTransaction $row, array $entryIds): void
    {
        DB::transaction(function () use ($row, $entryIds): void {
            // Whoever changes the payment at this very moment waits, and this sees what they did.
            JournalEntry::whereKey($row->journal_entry_id)->lockForUpdate()->first();
            $entries = $this->openEntries($row->user)->whereKey($entryIds)->lockForUpdate()->get();
            $current = $this->nearby->around($entries, fn (Builder $query) => $query->whereKey($row->id))->first();

            if ($current === null || $entries->count() !== count($entryIds) || ! $entries->every(fn (JournalEntry $entry) => $this->nearby->fits($entry, $current))) {
                throw new ConflictException('These can’t be the same payment any more. Load the page again.');
            }

            if (! $this->sum($entries)->isEqualTo($current->amount)) {
                throw new ConflictException('The entries must add up to the amount of the payment.');
            }

            $dates = [$current->journalEntry->entry_date, ...$entries->pluck('entry_date')];
            $this->lock->ensureOpen($current->user_id, $dates);

            $this->categories->split($current, $entries
                ->groupBy(fn (JournalEntry $entry) => $entry->categoryLine()->ledger_account_id)
                ->map($this->sum(...))
                ->all());

            foreach ($entries as $entry) {
                $current->groupedEntries()->create([
                    'user_id' => $entry->user_id,
                    'own_account_id' => $entry->own_account_id,
                    'ledger_account_id' => $entry->categoryLine()->ledger_account_id,
                    'entry_date' => $entry->entry_date,
                    'description' => $entry->description,
                    'amount' => $entry->amount(),
                ]);
                $current->journalEntry->takeTagsOf($entry);
                $entry->delete();
            }

            $this->settle($entries->pluck('own_account_id')->all());
            $this->record(AuditAction::EntryMatched, $current, $dates, $entries->pluck('description')->all());
        });
    }

    /** Puts the entries back as they were, with the tags the payment has now. The bank row keeps its categories. */
    public function ungroup(BankTransaction $row): void
    {
        DB::transaction(function () use ($row): void {
            $payment = JournalEntry::with('user')->lockForUpdate()->findOrFail($row->journal_entry_id);
            $parts = $row->groupedEntries()->with('ownAccount', 'category')->orderBy('id')->get();

            if ($parts->isEmpty()) {
                throw new ConflictException('This payment is not made of entries you added.');
            }

            $dates = [$payment->entry_date, ...$parts->pluck('entry_date')];
            $this->lock->ensureOpen($row->user_id, $dates);

            foreach ($parts as $part) {
                $isOut = $row->direction === Direction::Out;
                $entry = $this->ledger->move(
                    $payment->user,
                    $part->entry_date->toDateString(),
                    $part->description,
                    EntrySource::Manual,
                    to: $isOut ? $part->category : $part->ownAccount,
                    from: $isOut ? $part->ownAccount : $part->category,
                    amount: BigDecimal::of($part->amount),
                );
                $entry->update(['own_account_id' => $part->own_account_id]);
                $entry->takeTagsOf($payment);
                $part->delete();
            }

            $this->settle($parts->pluck('own_account_id')->all());
            $this->record(AuditAction::EntryUnmatched, $row, $dates, $parts->pluck('description')->all());
        });
    }

    /**
     * Bank rows with at least two smaller entries near them.
     *
     * @param  Collection<int, JournalEntry>|null  $about
     * @return list<array{row: BankTransaction, entries: Collection<int, JournalEntry>}>
     */
    private function near(User $user, ?Collection $about): array
    {
        $days = 2 * NearbyRows::MAX_DAYS;
        $entries = $about?->isEmpty() ? new Collection : $this->openEntries($user)
            ->when($about, fn (Builder $query) => $query->whereBetween('entry_date', [
                $about->min('entry_date')->copy()->subDays($days)->toDateString(),
                $about->max('entry_date')->copy()->addDays($days)->toDateString(),
            ]))
            ->get();

        if ($entries->count() < 2) {
            return [];
        }

        $smallest = $entries->map(fn (JournalEntry $entry) => $entry->amount())->reduce(fn (?BigDecimal $least, string $amount) => $least === null ? BigDecimal::of($amount) : BigDecimal::min($least, $amount));

        return $this->nearby->around($about ?? $entries, fn (Builder $query) => $query->whereBetween('amount', [(string) $smallest, (string) $this->sum($entries)]))
            ->map(fn (BankTransaction $row) => ['row' => $row, 'entries' => $entries
                ->filter(fn (JournalEntry $entry) => $this->nearby->fits($entry, $row) && BigDecimal::of($entry->amount())->isLessThan($row->amount))
                ->values(),
            ])
            ->filter(fn (array $near) => $near['entries']->count() > 1)
            ->values()
            ->all();
    }

    /** @return Builder<JournalEntry> added by hand, and not yet found in a statement */
    private function openEntries(User $user): Builder
    {
        return JournalEntry::with(ManualEntryService::RELATIONS)
            ->where('user_id', $user->id)
            ->where('source', EntrySource::Manual)
            ->whereDoesntHave('bankTransactions')
            ->orderBy('entry_date')
            ->orderBy('id');
    }

    /**
     * Every choice of entries that adds up to an amount.
     *
     * @param  Collection<int, JournalEntry>  $entries
     * @return list<Collection<int, JournalEntry>>
     */
    private function setsOf(Collection $entries, string $amount): array
    {
        // Whole paise, because thousands of sums are tried.
        $paise = fn (string $rupees) => BigDecimal::of($rupees)->withPointMovedRight(2)->toInt();
        $amounts = $entries->map(fn (JournalEntry $entry) => $paise($entry->amount()))->all();
        $wanted = $paise($amount);
        $sets = [];

        for ($choice = 1; $choice < 1 << count($amounts); $choice++) {
            $isChosen = fn (int $index) => ($choice >> $index & 1) === 1;

            if (array_sum(array_filter($amounts, $isChosen, ARRAY_FILTER_USE_KEY)) === $wanted) {
                $sets[] = $entries->filter(fn (JournalEntry $entry, int $index) => $isChosen($index))->values();
            }
        }

        return $sets;
    }

    /** @param Collection<int, JournalEntry> $entries */
    private function sum(Collection $entries): BigDecimal
    {
        return $entries->reduce(fn (BigDecimal $sum, JournalEntry $entry) => $sum->plus($entry->amount()), BigDecimal::zero());
    }

    /** @param list<int> $ledgerAccountIds */
    private function settle(array $ledgerAccountIds): void
    {
        BankAccount::with('ledgerAccount', 'user')->whereIn('ledger_account_id', $ledgerAccountIds)->get()->each($this->openingBalances->adjust(...));
    }

    /**
     * @param  list<CarbonInterface>  $dates
     * @param  list<string>  $descriptions
     */
    private function record(AuditAction $action, BankTransaction $row, array $dates, array $descriptions): void
    {
        $this->lock->record($row->user_id, $dates, $action, $row, ['description' => collect($descriptions)->join(', ', ' and '), 'amount' => $row->amount]);
    }
}
