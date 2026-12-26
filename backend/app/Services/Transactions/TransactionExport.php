<?php

namespace App\Services\Transactions;

use App\Enums\AccountSubtype;
use App\Enums\Direction;
use App\Filters\Transactions\TransactionFilter;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\User;
use Generator;

/**
 * A filtered list of transactions as rows of a file. A split payment gets a row for each part, so that the amounts can be
 * added up by category. With a category filter only its own parts are there, and the sum is the same as on the screen.
 */
class TransactionExport
{
    public const array HEADINGS = ['Date', 'Description', 'Shop or person', 'Account', 'Category', 'Money out', 'Money in', 'Tags', 'Added by hand'];

    public function __construct(private readonly TransactionService $transactions) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Generator<int, list<string|null>>
     */
    public function rows(User $user, array $filters): Generator
    {
        $wanted = (new TransactionFilter($filters))->wantedAccountIds($user);

        foreach ($this->transactions->allFor($user, $filters) as $item) {
            $entry = $item instanceof BankTransaction ? $item->journalEntry : $item;
            $parts = $item instanceof BankTransaction
                ? $item->parts()->filter(fn (JournalLine $part) => $wanted === null || $wanted->contains($part->ledger_account_id))
                : [$item->categoryLine()];
            $direction = $item instanceof BankTransaction ? $item->direction : $item->direction();

            foreach ($parts as $part) {
                yield [
                    ...$this->details($item),
                    $this->category($part->ledgerAccount),
                    $direction === Direction::Out ? $part->amount() : null,
                    $direction === Direction::In ? $part->amount() : null,
                    $entry->tags->pluck('name')->join(', '),
                    $item instanceof JournalEntry ? 'Yes' : 'No',
                ];
            }
        }
    }

    /** @return list<string|null> the day, description, shop or person, and account. The day is written so that no spreadsheet can swap day and month. */
    private function details(BankTransaction|JournalEntry $item): array
    {
        return $item instanceof BankTransaction
            ? [$item->transaction_date->toDateString(), $item->narration, $item->merchant?->name, $item->bankAccount->nickname]
            : [$item->entry_date->toDateString(), $item->description, null, $item->ownAccount->name];
    }

    private function category(LedgerAccount $account): string
    {
        return $account->subtype === AccountSubtype::Bank ? "Transfer: {$account->name}" : $account->fullName();
    }
}
