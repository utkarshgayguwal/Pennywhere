<?php

namespace App\Http\Resources\Rules;

use App\Models\CategorizationRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CategorizationRule */
class RuleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'value' => $this->value,
            'operator' => $this->operator,
            'category' => [
                'id' => $this->ledgerAccount->id,
                'name' => $this->ledgerAccount->name,
                'is_archived' => $this->ledgerAccount->isArchived(),
            ],
            'is_active' => $this->is_active,
        ];
    }
}
