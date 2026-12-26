<?php

namespace App\Http\Resources\Categories;

use App\Models\LedgerAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LedgerAccount */
class CategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'kind' => $this->categoryKind(),
            'name' => $this->name,
            'colour' => $this->colour,
            'icon' => $this->icon,
            'is_system' => $this->is_system,
            'is_archived' => $this->isArchived(),
        ];
    }
}
