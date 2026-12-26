<?php

namespace Database\Factories;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BankAccount> */
class BankAccountFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bank_id' => fn () => Bank::firstOrFail()->id,
            'ledger_account_id' => fn (array $attributes) => LedgerAccount::factory()->create([
                'user_id' => $attributes['user_id'],
                'type' => AccountType::Asset,
                'subtype' => AccountSubtype::Bank,
            ])->id,
            'nickname' => fake()->words(2, true),
            'account_number' => fake()->numerify('00000#######'),
        ];
    }
}
