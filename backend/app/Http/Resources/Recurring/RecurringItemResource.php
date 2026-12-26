<?php

namespace App\Http\Resources\Recurring;

use App\Models\RecurringItem;
use App\Services\Recurring\RecurringSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecurringItem */
class RecurringItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $schedule = app(RecurringSchedule::class);

        return [
            'id' => $this->id,
            'merchant' => ['id' => $this->merchant->id, 'name' => $this->merchant->name],
            'kind' => $this->kind,
            'frequency' => $this->frequency,
            'status' => $this->status,
            'amount' => (string) $this->amount(),
            'monthly_amount' => (string) $this->monthlyAmount(),
            'price_rise' => $this->priceRise()?->__toString(),
            'payments_count' => $this->payments->count(),
            'last_date' => $this->lastPayment()->transaction_date->toDateString(),
            'next_date' => $schedule->nextDate($this->resource)->toDateString(),
            'missed_date' => $schedule->missedDate($this->resource)?->toDateString(),
        ];
    }
}
