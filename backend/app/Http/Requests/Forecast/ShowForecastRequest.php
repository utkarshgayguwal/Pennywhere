<?php

namespace App\Http\Requests\Forecast;

use Illuminate\Foundation\Http\FormRequest;

class ShowForecastRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['months' => ['required', 'integer', 'in:3,6,12']];
    }
}
