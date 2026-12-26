<?php

namespace App\Services\Accounts;

use App\Enums\SystemAccount;
use App\Models\BankAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BankAccountService
{
    /** @return Collection<int, BankAccount> */
    public function listFor(User $user): Collection
    {
        return $user->bankAccounts()->with('bank')->orderBy('nickname')->get();
    }

    /**
     * Creates the bank account together with the ledger account that will hold its balance.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): BankAccount
    {
        return DB::transaction(function () use ($user, $data): BankAccount {
            $parent = $user->ledgerAccounts()->system(SystemAccount::BankAccounts)->firstOrFail();

            $ledgerAccount = $user->ledgerAccounts()->create([
                'parent_id' => $parent->id,
                'name' => $data['nickname'],
                'type' => $parent->type,
                'subtype' => $parent->subtype,
            ]);

            return $user->bankAccounts()
                ->create([...$data, 'ledger_account_id' => $ledgerAccount->id])
                ->load('bank');
        });
    }

    /** @param array<string, mixed> $data */
    public function update(BankAccount $account, array $data): BankAccount
    {
        return DB::transaction(function () use ($account, $data): BankAccount {
            $account->update($data);
            $account->ledgerAccount->update(['name' => $account->nickname]);

            return $account->load('bank');
        });
    }

    public function delete(BankAccount $account): void
    {
        DB::transaction(function () use ($account): void {
            $ledgerAccount = $account->ledgerAccount;
            $account->delete();
            $ledgerAccount->delete();
        });
    }
}
