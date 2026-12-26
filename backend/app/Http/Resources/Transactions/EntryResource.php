<?php

namespace App\Http\Resources\Transactions;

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
        $own = $this->ownLine();
        $category = $this->lines->firstOrFail(fn ($line) => $line->isNot($own))->ledgerAccount;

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
        ];
    }
}
