<?php

namespace App\Http\Resources\Auth;

use App\Models\Passkey;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Passkey */
class PasskeyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            // Where it is kept, such as "Google Password Manager". Null when the device doesn't say.
            'kept_in' => $this->authenticator,
            'created_at' => $this->created_at,
            'last_used_at' => $this->last_used_at,
        ];
    }
}
