<?php

namespace App\Http\Requests\Goals;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Models\BankAccount;
use App\Models\LedgerAccount;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class SaveGoalRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'target_amount' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'target_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
            'ledger_account_id' => ['required', 'integer', $this->holdsSavings(...)],
            'counts_all' => ['required', 'boolean'],
            // What is there already, for a goal that has no amounts of its own yet.
            'saved' => ['nullable', 'decimal:0,2', 'gte:0', 'max:9999999999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['target_amount.gt' => 'Enter an amount above zero.'];
    }

    private function holdsSavings(string $attribute, mixed $value, Closure $fail): void
    {
        $account = LedgerAccount::where('user_id', $this->user()->id)->where('type', AccountType::Asset)
            ->where(fn ($query) => $query->whereNull('subtype')->orWhereNot('subtype', AccountSubtype::Person))->find($value);

        // The heading above the bank accounts holds no money itself.
        if ($account === null || ($account->subtype === AccountSubtype::Bank && BankAccount::where('ledger_account_id', $account->id)->doesntExist())) {
            $fail('Choose a bank account, cash or an investment of your own.');
        }
    }
}
