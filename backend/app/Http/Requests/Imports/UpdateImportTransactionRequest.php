<?php

namespace App\Http\Requests\Imports;

use App\Models\LedgerAccount;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateImportTransactionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (LedgerAccount::where('user_id', $this->user()->id)->choices()->whereKey($value)->doesntExist()) {
                    $fail('Choose one of your own categories.');
                }
            }],
            'remember' => ['sometimes', 'boolean'],
        ];
    }
}
