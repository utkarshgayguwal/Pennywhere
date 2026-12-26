<?php

namespace App\Http\Resources\Imports;

use App\Models\StatementImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StatementImport */
class ImportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account' => ['id' => $this->bankAccount->id, 'nickname' => $this->bankAccount->nickname],
            'status' => $this->status,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'opening_balance' => $this->opening_balance,
            'closing_balance' => $this->closing_balance,
            'balance_difference' => $this->balance_difference,
            'balance_breaks' => $this->balance_breaks ?? [],
            'new_rows' => $this->new_rows,
            'duplicate_rows' => $this->duplicate_rows,
            'error_message' => $this->error_message,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
