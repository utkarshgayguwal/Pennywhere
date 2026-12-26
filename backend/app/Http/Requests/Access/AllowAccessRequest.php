<?php

namespace App\Http\Requests\Access;

use App\Enums\AccessScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AllowAccessRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'scope' => ['required', Rule::enum(AccessScope::class)],
            'days' => ['required', 'integer', Rule::in([1, 7, 30])],
        ];
    }

    public function scope(): AccessScope
    {
        return $this->enum('scope', AccessScope::class);
    }
}
