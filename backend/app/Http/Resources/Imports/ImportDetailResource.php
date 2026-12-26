<?php

namespace App\Http\Resources\Imports;

use App\Enums\ImportStatus;
use Illuminate\Http\Request;

/**
 * An import with the extra checks shown in its preview.
 */
class ImportDetailResource extends ImportResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $isReady = $this->status === ImportStatus::Ready;
        $previous = $isReady ? $this->previousBalance() : null;

        return [
            ...parent::toArray($request),
            'sets_opening_balance' => $isReady && $this->isEarliest(),
            // Set when a statement between this one and the one before it seems to be missing.
            'gap' => $previous !== null && $previous !== $this->opening_balance
                ? ['previous_closing_balance' => $previous]
                : null,
        ];
    }
}
