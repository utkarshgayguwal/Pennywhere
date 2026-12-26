<?php

namespace App\Http\Resources\Ledger;

use App\Models\AuditLog;
use App\Models\BankTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuditLog */
class AuditLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,
            'changes' => (object) $this->changes,
            'transaction' => $this->record instanceof BankTransaction ? [
                'date' => $this->record->transaction_date->toDateString(),
                'narration' => $this->record->narration,
                'amount' => $this->record->amount,
                'direction' => $this->record->direction,
            ] : null,
            'created_at' => $this->created_at,
        ];
    }
}
