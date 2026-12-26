<?php

namespace App\Services\Imports;

use App\Enums\CategorySource;
use App\Enums\Direction;
use App\Enums\SystemAccount;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\LedgerAccount;
use App\Parsers\StatementRow;
use Illuminate\Database\Eloquent\Builder;

/**
 * Proposes a category for a new row. Merchant and keyword rules join in the next step of the plan.
 */
class CategorySuggester
{
    /** @return array{ledger_account_id: int, category_source: CategorySource} */
    public function suggest(BankAccount $account, StatementRow $row): array
    {
        if ($row->upiNumber !== null) {
            $original = $row->direction === Direction::In
                ? $this->sameUpiPayment($account, $row)->where('bank_account_id', $account->id)->first()
                : null;

            if ($original !== null) {
                return ['ledger_account_id' => $original->ledger_account_id, 'category_source' => CategorySource::Refund];
            }

            $otherSide = $this->sameUpiPayment($account, $row)
                ->where('bank_account_id', '!=', $account->id)
                ->whereNotNull('journal_entry_id')
                ->with('bankAccount')
                ->first();

            if ($otherSide !== null) {
                return ['ledger_account_id' => $otherSide->bankAccount->ledger_account_id, 'category_source' => CategorySource::Transfer];
            }
        }

        return [
            'ledger_account_id' => $this->uncategorized($account, $row->direction),
            'category_source' => CategorySource::None,
        ];
    }

    /** @return Builder<BankTransaction> */
    private function sameUpiPayment(BankAccount $account, StatementRow $row): Builder
    {
        return BankTransaction::where('user_id', $account->user_id)
            ->where('upi_number', $row->upiNumber)
            ->where('amount', (string) $row->amount)
            ->where('direction', $row->direction->opposite())
            ->orderBy('id');
    }

    private function uncategorized(BankAccount $account, Direction $direction): int
    {
        $system = $direction === Direction::Out ? SystemAccount::Uncategorized : SystemAccount::UncategorizedIncome;

        return LedgerAccount::where('user_id', $account->user_id)->system($system)->valueOrFail('id');
    }
}
