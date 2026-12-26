<?php

namespace App\Http\Resources\Accounts;

use App\Models\BankAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Never includes the full account number, only its last four digits.
 *
 * @mixin BankAccount
 */
class BankAccountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ledger_account_id' => $this->ledger_account_id,
            'bank' => new BankResource($this->bank),
            'nickname' => $this->nickname,
            'last_four' => $this->last_four,
            'opening_balance' => $this->opening_balance,
            'opening_date' => $this->opening_date?->toDateString(),
            // Once a statement is in the ledger, the opening balance comes from the bank.
            'opening_locked' => $this->hasConfirmedImports(),
        ];
    }
}
