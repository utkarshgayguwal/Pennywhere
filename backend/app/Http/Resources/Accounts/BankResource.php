<?php

namespace App\Http\Resources\Accounts;

use App\Models\Bank;
use App\Parsers\ParserRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bank */
class BankResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'can_import' => app(ParserRegistry::class)->for($this->resource) !== null,
        ];
    }
}
