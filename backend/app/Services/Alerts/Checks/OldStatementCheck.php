<?php

namespace App\Services\Alerts\Checks;

use App\Models\BankTransaction;
use App\Models\User;
use App\Services\Reports\Period;

/** The newest statement of a bank account ended long ago, so every other number is behind too. */
class OldStatementCheck implements AlertCheck
{
    public function find(User $user, ?string $limit): array
    {
        $before = Period::today()->subDays((int) $limit)->toDateString();

        return BankTransaction::where('bank_transactions.user_id', $user->id)
            ->whereNotNull('journal_entry_id')
            ->join('bank_accounts', 'bank_accounts.id', '=', 'bank_transactions.bank_account_id')
            ->groupBy('bank_accounts.id', 'bank_accounts.nickname')
            ->havingRaw('MAX(transaction_date) < ?', [$before])
            ->orderBy('bank_accounts.id')
            ->selectRaw('bank_accounts.id, bank_accounts.nickname, MAX(transaction_date) AS newest')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $account) => ["old:{$account->id}:{$account->newest}" => ['name' => $account->nickname, 'date' => $account->newest]])
            ->all();
    }
}
