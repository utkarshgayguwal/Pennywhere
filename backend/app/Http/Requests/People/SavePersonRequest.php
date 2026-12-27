<?php

namespace App\Http\Requests\People;

use App\Models\LedgerAccount;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class SavePersonRequest extends FormRequest
{
    /** @return array<string, mixed> "opening" is below zero when the user owed the person */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', $this->isNew(...)],
            'opening' => ['nullable', 'decimal:0,2', 'between:-9999999999999,9999999999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['opening.decimal' => 'Enter an amount with at most 2 decimals.'];
    }

    private function isNew(string $attribute, mixed $value, Closure $fail): void
    {
        /** @var LedgerAccount|null $person */
        $person = $this->route('person');

        if ($this->user()->ledgerAccounts()->people()->where('name', $value)->when($person, fn ($query) => $query->whereKeyNot($person->id))->exists()) {
            $fail('You already have a person with this name.');
        }
    }
}
