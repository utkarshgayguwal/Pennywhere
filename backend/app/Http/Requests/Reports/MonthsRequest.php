<?php

namespace App\Http\Requests\Reports;

use Illuminate\Validation\Validator;

/**
 * A period that is shown month by month, so it can't be endless.
 */
class MonthsRequest extends PeriodRequest
{
    private const int MOST_MONTHS = 24;

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && count($this->period()->monthNames()) > self::MOST_MONTHS) {
                $validator->errors()->add('to', 'Choose at most '.self::MOST_MONTHS.' months.');
            }
        }];
    }
}
