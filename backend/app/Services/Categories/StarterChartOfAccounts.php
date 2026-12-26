<?php

namespace App\Services\Categories;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Enums\SystemAccount;
use App\Models\User;

/**
 * Copies the starter accounts and categories into a new user's own tables, where they can change them freely.
 */
class StarterChartOfAccounts
{
    /** Shared costs. Money sent to a friend adds to it, and money a friend sends back is taken off. */
    public const string FRIENDS = '5720';

    public function createFor(User $user): void
    {
        foreach ($this->accounts() as $account) {
            $children = $account['children'] ?? [];
            unset($account['children']);

            $account['is_system'] = SystemAccount::tryFrom($account['code']) !== null;
            $parent = $user->ledgerAccounts()->create($account);

            foreach ($children as $code => $name) {
                $user->ledgerAccounts()->create([
                    'parent_id' => $parent->id,
                    'code' => (string) $code,
                    'name' => $name,
                    'type' => $parent->type,
                    'subtype' => $parent->subtype,
                    'colour' => $parent->colour,
                ]);
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function accounts(): array
    {
        $asset = AccountType::Asset;
        $liability = AccountType::Liability;
        $income = AccountType::Income;
        $expense = AccountType::Expense;
        $investment = AccountSubtype::Investment;

        return [
            ['code' => '1000', 'name' => 'Bank accounts', 'type' => $asset, 'subtype' => AccountSubtype::Bank],
            ['code' => '1100', 'name' => 'Cash', 'type' => $asset, 'subtype' => AccountSubtype::Cash],
            ['code' => '1200', 'name' => 'Wallets', 'type' => $asset, 'subtype' => AccountSubtype::Wallet],
            ['code' => '1310', 'name' => 'Mutual funds', 'type' => $asset, 'subtype' => $investment, 'colour' => '#0F766E'],
            ['code' => '1320', 'name' => 'Stocks', 'type' => $asset, 'subtype' => $investment, 'colour' => '#1D4ED8'],
            ['code' => '1330', 'name' => 'Fixed deposits', 'type' => $asset, 'subtype' => $investment, 'colour' => '#A16207'],

            ['code' => '2000', 'name' => 'Credit cards', 'type' => $liability, 'subtype' => AccountSubtype::CreditCard],
            ['code' => '2100', 'name' => 'Loans', 'type' => $liability, 'subtype' => AccountSubtype::Loan],

            ['code' => '3000', 'name' => 'Opening balances', 'type' => AccountType::Equity],

            ['code' => '4000', 'name' => 'Salary', 'type' => $income, 'colour' => '#15803D'],
            // Money the user's family sends them.
            ['code' => '4050', 'name' => 'Allowance', 'type' => $income, 'colour' => '#BE185D'],
            ['code' => '4100', 'name' => 'Interest', 'type' => $income, 'colour' => '#0F766E'],
            ['code' => '4200', 'name' => 'Dividends', 'type' => $income, 'colour' => '#1D4ED8'],
            ['code' => '4300', 'name' => 'Cashback and rewards', 'type' => $income, 'colour' => '#A16207'],
            ['code' => '4900', 'name' => 'Other income', 'type' => $income, 'colour' => '#4B5563'],
            ['code' => '4999', 'name' => 'Uncategorized income', 'type' => $income, 'colour' => '#6B7280'],

            ['code' => '5000', 'name' => 'Food', 'type' => $expense, 'colour' => '#C2410C', 'children' => [
                '5010' => 'Groceries', '5020' => 'Eating out', '5030' => 'Mess',
            ]],
            ['code' => '5100', 'name' => 'Home', 'type' => $expense, 'colour' => '#1D4ED8', 'children' => [
                '5110' => 'Rent', '5120' => 'Electricity', '5130' => 'Water and gas', '5140' => 'Repairs',
            ]],
            ['code' => '5200', 'name' => 'Transport', 'type' => $expense, 'colour' => '#0F766E', 'children' => [
                '5210' => 'Fuel', '5220' => 'Cabs and autos', '5230' => 'Bus, train and metro',
            ]],
            ['code' => '5300', 'name' => 'Phone and internet', 'type' => $expense, 'colour' => '#0369A1', 'children' => [
                '5310' => 'Mobile recharge', '5320' => 'Broadband',
            ]],
            ['code' => '5350', 'name' => 'Subscriptions', 'type' => $expense, 'colour' => '#9D174D'],
            ['code' => '5400', 'name' => 'Shopping', 'type' => $expense, 'colour' => '#A16207', 'children' => [
                '5410' => 'Clothes', '5420' => 'Electronics',
            ]],
            ['code' => '5450', 'name' => 'Health', 'type' => $expense, 'colour' => '#B91C1C', 'children' => [
                '5460' => 'Medicines', '5470' => 'Doctor and tests',
            ]],
            ['code' => '5500', 'name' => 'Travel', 'type' => $expense, 'colour' => '#047857'],
            ['code' => '5550', 'name' => 'Entertainment', 'type' => $expense, 'colour' => '#BE185D'],
            ['code' => '5600', 'name' => 'Education', 'type' => $expense, 'colour' => '#4338CA'],
            ['code' => '5650', 'name' => 'Personal care', 'type' => $expense, 'colour' => '#B45309'],
            ['code' => '5700', 'name' => 'Family and gifts', 'type' => $expense, 'colour' => '#9F1239'],
            ['code' => self::FRIENDS, 'name' => 'Friends', 'type' => $expense, 'colour' => '#6D28D9'],
            ['code' => '5750', 'name' => 'Insurance', 'type' => $expense, 'colour' => '#3F6212'],
            ['code' => '5800', 'name' => 'Loan interest', 'type' => $expense, 'colour' => '#7C2D12'],
            ['code' => '5850', 'name' => 'Taxes', 'type' => $expense, 'colour' => '#374151'],
            ['code' => '5900', 'name' => 'Bank charges', 'type' => $expense, 'colour' => '#4B5563'],
            ['code' => '5999', 'name' => 'Uncategorized', 'type' => $expense, 'colour' => '#6B7280'],
        ];
    }
}
