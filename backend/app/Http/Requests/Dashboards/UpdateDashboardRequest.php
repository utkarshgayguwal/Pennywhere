<?php

namespace App\Http\Requests\Dashboards;

use App\Enums\DateRange;
use App\Enums\WidgetSize;
use App\Enums\WidgetType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDashboardRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date_range' => ['sometimes', 'required', Rule::enum(DateRange::class)],
            // Can be empty: a user may remove every block.
            'widgets' => ['sometimes', 'present', 'list'],
            'widgets.*.type' => ['required', 'distinct', Rule::enum(WidgetType::class)],
            'widgets.*.size' => ['required', Rule::enum(WidgetSize::class)],
        ];
    }
}
