<?php

namespace App\Http\Requests\Reports;

use App\Enums\CategoryKind;
use Illuminate\Validation\Rule;

class CategoryReportRequest extends MonthsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'kind' => ['required', Rule::enum(CategoryKind::class)]];
    }

    public function kind(): CategoryKind
    {
        return $this->enum('kind', CategoryKind::class);
    }
}
