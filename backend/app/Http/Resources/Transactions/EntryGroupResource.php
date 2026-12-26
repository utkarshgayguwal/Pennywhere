<?php

namespace App\Http\Resources\Transactions;

use App\Models\BankTransaction;
use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A bank row, with entries added by hand that can be parts of it.
 *
 * @property-read array{row: BankTransaction, entries: Collection<int, JournalEntry>} $resource
 */
class EntryGroupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        ['row' => $row, 'entries' => $entries] = $this->resource;

        return [
            'id' => $row->id,
            'date' => $row->transaction_date->toDateString(),
            'narration' => $row->narration,
            'account' => $row->bankAccount->nickname,
            'amount' => $row->amount,
            'entries' => $entries->map(fn (JournalEntry $entry) => [
                'id' => $entry->id,
                'date' => $entry->entry_date->toDateString(),
                'description' => $entry->description,
                'amount' => $entry->amount(),
            ])->all(),
        ];
    }
}
