<?php

namespace App\Http\Requests\Reports;

use App\Enums\CategoryKind;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryReportRequest extends PeriodRequest
{
    private const int MOST_MONTHS = 24;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'kind' => ['required', Rule::enum(CategoryKind::class)]];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && count($this->period()->monthNames()) > self::MOST_MONTHS) {
                $validator->errors()->add('to', 'Choose at most '.self::MOST_MONTHS.' months.');
            }
        }];
    }

    public function kind(): CategoryKind
    {
        return $this->enum('kind', CategoryKind::class);
    }
}
