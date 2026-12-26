<?php

namespace App\Http\Requests\Loans;

use Illuminate\Foundation\Http\FormRequest;

class PlanLoanRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $amount = ['nullable', 'decimal:0,2', 'gte:0', 'max:9999999999999'];

        return ['extra' => $amount, 'once' => $amount];
    }
}
