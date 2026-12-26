<?php

namespace App\Http\Resources\Imports;

use App\Models\BankTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BankTransaction */
class BankTransactionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $category = $this->currentCategory();

        return [
            'id' => $this->id,
            'date' => $this->transaction_date->toDateString(),
            'post_date' => $this->post_date?->toDateString(),
            'narration' => $this->narration,
            'direction' => $this->direction,
            'amount' => $this->amount,
            'balance_after' => $this->balance_after,
            'page' => $this->source_page,
            'category' => ['id' => $category->id, 'name' => $this->journalEntry === null ? $category->name : $this->parts()->pluck('ledgerAccount.name')->join(', ', ' and ')],
            'category_source' => $this->category_source,
            'merchant' => $this->merchant === null ? null : [
                'name' => $this->merchant->name,
                'remembered_category_id' => $this->merchant->default_ledger_account_id,
            ],
        ];
    }
}
