<?php

namespace App\Http\Requests\Alerts;

use Illuminate\Foundation\Http\FormRequest;

class ReadAlertsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['keys' => ['required', 'list', 'max:500'], 'keys.*' => ['required', 'string', 'max:100', 'distinct', 'regex:/^[a-z]+:[a-z0-9:-]+$/']];
    }
}
