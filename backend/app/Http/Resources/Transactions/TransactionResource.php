<?php

namespace App\Http\Resources\Transactions;

use App\Enums\AccountSubtype;
use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Enums\RecurringStatus;
use App\Models\BankTransaction;
use App\Models\GroupedEntry;
use App\Models\JournalLine;
use App\Services\Recurring\RecurringService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BankTransaction */
class TransactionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $category = $this->currentCategory();

        return [
            'id' => $this->id,
            'by_hand' => false,
            'date' => $this->transaction_date->toDateString(),
            'narration' => $this->narration,
            'direction' => $this->direction,
            'amount' => $this->amount,
            'account' => ['id' => $this->bankAccount->id, 'nickname' => $this->bankAccount->nickname],
            'page' => $this->source_page,
            'category' => ['id' => $category->id, 'name' => $category->name],
            // How a split payment is divided. Empty for any other.
            'parts' => $this->isSplit() ? $this->parts()->map(fn (JournalLine $part) => [
                'category' => ['id' => $part->ledgerAccount->id, 'name' => $part->ledgerAccount->name],
                'amount' => $part->amount(),
            ]) : [],
            'tags' => $this->journalEntry->tags->map->only('id', 'name'),
            'is_transfer' => $category->subtype === AccountSubtype::Bank,
            // A transfer whose row in the other account's statement is still missing has only one.
            'is_matched' => $this->journalEntry->bankTransactions->count() > 1,
            // What the user had written down about this payment before the statement came.
            'entry' => $this->journalEntry->source === EntrySource::Manual
                ? ['id' => $this->journalEntry->id, 'description' => $this->journalEntry->description]
                : null,
            // The same, when it was several entries.
            'grouped_entries' => $this->groupedEntries->map(fn (GroupedEntry $entry) => $entry->only('id', 'description', 'amount')),
            'can_repeat' => $this->direction === Direction::Out && $this->merchant !== null && RecurringService::canRepeat($category),
            // The frequency of the recurring payment it belongs to. A suggestion does not count until the user agrees.
            'repeats' => $this->recurringItem?->status === RecurringStatus::Active ? $this->recurringItem->frequency : null,
            'merchant' => $this->merchant === null ? null : [
                'id' => $this->merchant->id,
                'name' => $this->merchant->name,
                'remembered_category_id' => $this->merchant->default_ledger_account_id,
            ],
        ];
    }
}
