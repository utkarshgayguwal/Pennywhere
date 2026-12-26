<?php

namespace App\Http\Resources\Transactions;

use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the transaction list: a bank row, or an entry added by hand.
 */
class ListedTransactionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ($this->resource instanceof JournalEntry ? new EntryResource($this->resource) : new TransactionResource($this->resource))->toArray($request);
    }
}
