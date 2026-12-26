<?php

namespace App\Http\Resources\Merchants;

use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Merchant */
class MerchantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind,
            'category' => $this->defaultCategory === null ? null : ['id' => $this->defaultCategory->id, 'name' => $this->defaultCategory->name],
            'bank_names' => $this->aliases->pluck('pattern'),
            'transactions_count' => $this->transactions_count,
        ];
    }
}
