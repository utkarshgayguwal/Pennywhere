<?php

namespace App\Http\Resources\Categories;

use App\Enums\AccountSubtype;
use App\Models\LedgerAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LedgerAccount */
class CategoryChoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'group' => $this->categoryKind()->value ?? ($this->subtype === AccountSubtype::Person ? 'person' : 'moved'),
            'is_system' => $this->is_system,
        ];
    }
}
