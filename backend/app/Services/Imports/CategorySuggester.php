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
use App\Services\Transactions\TransferService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Proposes a category for a new row. The user's own choices come before keyword rules.
 */
class CategorySuggester
{
    public function __construct(private readonly TransferService $transfers) {}

    /**
     * @param  Collection<int, CategorizationRule>  $rules  in the order they are tried
     * @return array{ledger_account_id: int, category_source: CategorySource}
     */
    public function suggest(BankAccount $account, StatementRow $row, ?Merchant $merchant, Collection $rules): array
    {
        $marked = $this->transfers->awaiting($account, $row->direction, (string) $row->amount, $row->date, $row->upiNumber);

        if ($marked !== null) {
            return ['ledger_account_id' => $marked->bankAccount->ledger_account_id, 'category_source' => CategorySource::Transfer];
        }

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

        return $this->choose($account->user_id, $row->direction, $row->narration, $merchant, $rules);
    }

    /** @return Collection<int, CategorizationRule> in the order they are tried */
    public function rulesFor(int $userId): Collection
    {
        return CategorizationRule::where('user_id', $userId)
            ->where('is_active', true)
            ->with('ledgerAccount')
            ->orderBy('priority')
            ->orderBy('id')
            ->get();
    }

    /**
     * What the user's remembered categories and rules say, without looking at other payments.
     *
     * @param  Collection<int, CategorizationRule>  $rules
     * @return array{ledger_account_id: int, category_source: CategorySource}
     */
    public function choose(int $userId, Direction $direction, string $narration, ?Merchant $merchant, Collection $rules): array
    {
        if ($merchant?->defaultCategory?->accepts($direction)) {
            return ['ledger_account_id' => $merchant->default_ledger_account_id, 'category_source' => CategorySource::Merchant];
        }

        $rule = $rules->first(fn (CategorizationRule $rule) => $rule->ledgerAccount->accepts($direction) && $rule->matches($narration));

        if ($rule !== null) {
            return ['ledger_account_id' => $rule->ledger_account_id, 'category_source' => CategorySource::Rule];
        }

        return ['ledger_account_id' => $this->uncategorized($userId, $direction), 'category_source' => CategorySource::None];
    }

    /** @return Builder<BankTransaction> */
    private function sameUpiPayment(BankAccount $account, StatementRow $row): Builder
    {
        return BankTransaction::oppositeUpiPayment($account->user_id, $row->upiNumber, (string) $row->amount, $row->direction);
    }

    private function uncategorized(int $userId, Direction $direction): int
    {
        return LedgerAccount::where('user_id', $userId)->system(SystemAccount::uncategorized($direction))->valueOrFail('id');
    }
}
