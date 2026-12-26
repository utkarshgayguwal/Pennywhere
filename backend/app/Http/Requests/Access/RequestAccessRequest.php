<?php

namespace App\Http\Requests\Access;

use App\Enums\AccessScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RequestAccessRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'scope' => ['required', Rule::enum(AccessScope::class)],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Say why you need it. The user reads this before deciding.',
            'reason.min' => 'Say a little more. The user reads this before deciding.',
        ];
    }

    public function scope(): AccessScope
    {
        return $this->enum('scope', AccessScope::class);
    }
}
