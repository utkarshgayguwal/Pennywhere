<?php

namespace App\Services\Accounts;

use App\Enums\SystemAccount;
use App\Exceptions\ConflictException;
use App\Models\BankAccount;
use App\Models\Goal;
use App\Models\GroupedEntry;
use App\Models\User;
use App\Services\Ledger\OpeningBalanceService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BankAccountService
{
    public function __construct(private readonly OpeningBalanceService $openingBalances) {}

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

            $account = $user->bankAccounts()->create([...$data, 'ledger_account_id' => $ledgerAccount->id])->refresh();
            $this->openingBalances->sync($account);

            return $account->load('bank');
        });
    }

    /** @param array<string, mixed> $data */
    public function update(BankAccount $account, array $data): BankAccount
    {
        return DB::transaction(function () use ($account, $data): BankAccount {
            $account->fill($data);

            $isNewOpening = $account->isDirty(['opening_balance', 'opening_date']);

            if ($isNewOpening && $account->hasConfirmedImports()) {
                throw new ConflictException('The opening balance comes from your first statement, so it can’t be changed.');
            }

            $account->save();
            $account->ledgerAccount->update(['name' => $account->nickname]);
            $isNewOpening ? $this->openingBalances->sync($account) : $this->openingBalances->rename($account);

            return $account->load('bank');
        });
    }

    public function delete(BankAccount $account): void
    {
        DB::transaction(function () use ($account): void {
            if ($account->imports()->exists()) {
                throw new ConflictException('This account has statements, so it can’t be deleted.');
            }

            $ledgerAccount = $account->ledgerAccount;
            $this->openingBalances->remove($account);

            if ($ledgerAccount->journalLines()->exists() || GroupedEntry::where('own_account_id', $ledgerAccount->id)->exists()) {
                throw new ConflictException('Transfers or entries you added use this account, so it can’t be deleted.');
            }

            if (Goal::where('ledger_account_id', $ledgerAccount->id)->exists()) {
                throw new ConflictException('A savings goal uses this account. Choose another account for the goal first.');
            }

            $account->delete();
            $ledgerAccount->delete();
        });
    }
}
