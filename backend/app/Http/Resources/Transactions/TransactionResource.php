<?php

namespace App\Http\Resources\Transactions;

use App\Enums\AccountSubtype;
use App\Models\BankTransaction;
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
            'date' => $this->transaction_date->toDateString(),
            'narration' => $this->narration,
            'direction' => $this->direction,
            'amount' => $this->amount,
            'account' => ['id' => $this->bankAccount->id, 'nickname' => $this->bankAccount->nickname],
            'page' => $this->source_page,
            'category' => ['id' => $category->id, 'name' => $category->name],
            'is_transfer' => $category->subtype === AccountSubtype::Bank,
            'merchant' => $this->merchant === null ? null : [
                'id' => $this->merchant->id,
                'name' => $this->merchant->name,
                'remembered_category_id' => $this->merchant->default_ledger_account_id,
            ],
        ];
    }
}
