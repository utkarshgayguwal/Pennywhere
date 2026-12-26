<?php

namespace App\Services\Imports;

use App\Enums\CategorySource;
use App\Enums\Direction;
use App\Enums\SystemAccount;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\CategorizationRule;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Parsers\StatementRow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Proposes a category for a new row. The user's own choices come before keyword rules.
 */
class CategorySuggester
{
    /**
     * @param  Collection<int, CategorizationRule>  $rules  in the order they are tried
     * @return array{ledger_account_id: int, category_source: CategorySource}
     */
    public function suggest(BankAccount $account, StatementRow $row, ?Merchant $merchant, Collection $rules): array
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

        if ($merchant?->defaultCategory?->accepts($row->direction)) {
            return ['ledger_account_id' => $merchant->default_ledger_account_id, 'category_source' => CategorySource::Merchant];
        }

        $rule = $rules->first(fn (CategorizationRule $rule) => $rule->ledgerAccount->accepts($row->direction) && $rule->matches($row->narration));

        if ($rule !== null) {
            return ['ledger_account_id' => $rule->ledger_account_id, 'category_source' => CategorySource::Rule];
        }

        return [
            'ledger_account_id' => $this->uncategorized($account, $row->direction),
            'category_source' => CategorySource::None,
        ];
    }

    /** @return Builder<BankTransaction> */
    private function sameUpiPayment(BankAccount $account, StatementRow $row): Builder
    {
        return BankTransaction::oppositeUpiPayment($account->user_id, $row->upiNumber, (string) $row->amount, $row->direction);
    }

    private function uncategorized(BankAccount $account, Direction $direction): int
    {
        $system = $direction === Direction::Out ? SystemAccount::Uncategorized : SystemAccount::UncategorizedIncome;

        return LedgerAccount::where('user_id', $account->user_id)->system($system)->valueOrFail('id');
    }
}
