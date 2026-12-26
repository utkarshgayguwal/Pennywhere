<?php

namespace App\Http\Requests\Dashboards;

use App\Services\Reports\Period;
use Illuminate\Foundation\Http\FormRequest;

class ShowWidgetRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:2099-12-31'],
        ];
    }

    public function period(): Period
    {
        return Period::between($this->validated('from'), $this->validated('to'));
    }
}
