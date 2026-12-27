<?php

namespace App\Http\Requests\Auth;

use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;

class StorePasskeyRequest extends PasskeyRegistrationRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'name' => ['required', 'string', 'max:60']];
    }
}
