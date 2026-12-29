<?php

namespace App\Http\Requests\Accounts;

use App\Models\UpiId;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SaveUpiIdRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('upi_id'))) {
            $this->merge(['upi_id' => Str::lower(preg_replace('/\s+/', '', $this->input('upi_id')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['upi_id' => ['bail', 'required', 'string', 'max:255', 'regex:/^[a-z0-9._-]{2,}@[a-z][a-z0-9.]+$/', $this->isNew(...)]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['upi_id.regex' => 'Enter a UPI ID such as name@bank.'];
    }

    /** An ID sends its money to one account. */
    private function isNew(string $attribute, string $value, Closure $fail): void
    {
        $saved = UpiId::with('bankAccount')->where('user_id', $this->user()->id)->where('lookup_hash', UpiId::hash($value))->first();

        if ($saved !== null) {
            $fail("This UPI ID is already saved for {$saved->bankAccount->nickname}.");
        }
    }
}
