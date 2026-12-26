<?php

namespace App\Http\Resources\Transactions;

use App\Enums\AccountSubtype;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An entry added by hand, in the shape of a bank transaction where they have the same things.
 *
 * @mixin JournalEntry
 */
class EntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $category = $this->categoryLine()->ledgerAccount;

        return [
            'id' => $this->id,
            'by_hand' => true,
            'date' => $this->entry_date->toDateString(),
            'narration' => $this->description,
            'direction' => $this->direction(),
            'amount' => $this->amount(),
            // A ledger account, because cash and cards are no bank accounts.
            'account' => ['id' => $this->ownAccount->id, 'nickname' => $this->ownAccount->name],
            'category' => ['id' => $category->id, 'name' => $category->name],
            'tags' => $this->tags->map->only('id', 'name'),
            // Set for a bank payment, which should turn up in a statement some day.
            'is_bank_payment' => $this->ownAccount->subtype === AccountSubtype::Bank,
            'look_alikes' => $this->whenLoaded('lookAlikes', fn () => $this->lookAlikes->take(3)->map(fn (BankTransaction $row) => [
                'id' => $row->id,
                'date' => $row->transaction_date->toDateString(),
                'narration' => $row->narration,
                'account' => $row->bankAccount->nickname,
            ]), []),
            // Other entries that together with this one add up to a bank row.
            'group' => $this->whenLoaded('group', fn () => $this->group === null ? null : new EntryGroupResource($this->group), null),
        ];
    }
}
