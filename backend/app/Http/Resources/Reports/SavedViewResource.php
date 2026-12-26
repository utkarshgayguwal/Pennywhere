<?php

namespace App\Http\Resources\Reports;

use App\Models\SavedView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SavedView */
class SavedViewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'screen' => $this->screen, 'name' => $this->name, 'filters' => (object) $this->filters];
    }
}
