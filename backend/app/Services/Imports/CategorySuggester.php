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
use App\Models\UpiId;
use App\Services\Accounts\OwnUpiIds;
use App\Services\Transactions\TransferService;
use Illuminate\Database\Eloquent\Collection;

/**
 * Proposes a category for a new row. The user's own choices come before keyword rules.
 */
class CategorySuggester
{
    public function __construct(private readonly TransferService $transfers, private readonly OwnUpiIds $own) {}

    /**
     * What another payment of the user says: this one is its refund, or the other side of a transfer.
     *
     * @return array{ledger_account_id: int, category_source: CategorySource}|null
     */
    public function paired(BankAccount $account, Direction $direction, string $amount, string $date, ?string $upiNumber): ?array
    {
        $marked = $this->transfers->awaiting($account, $direction, $amount, $date, $upiNumber);

        if ($marked !== null) {
            return ['ledger_account_id' => $marked->bankAccount->ledger_account_id, 'category_source' => CategorySource::Transfer];
        }

        if ($upiNumber !== null) {
            $samePayment = fn () => BankTransaction::oppositeUpiPayment($account->user_id, $upiNumber, $amount, $direction);
            $original = $direction === Direction::In
                ? $samePayment()->where('bank_account_id', $account->id)->first()
                : null;

            if ($original !== null) {
                return ['ledger_account_id' => $original->ledger_account_id, 'category_source' => CategorySource::Refund];
            }

            $otherSide = $samePayment()
                ->where('bank_account_id', '!=', $account->id)
                ->whereNotNull('journal_entry_id')
                ->with('bankAccount')
                ->first();

            if ($otherSide !== null) {
                return ['ledger_account_id' => $otherSide->bankAccount->ledger_account_id, 'category_source' => CategorySource::Transfer];
            }
        }

        return null;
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
     * What the user's own UPI IDs, remembered categories and rules say, without looking at other payments.
     *
     * @param  string  $narration  as it is saved
     * @param  Collection<int, CategorizationRule>  $rules  from rulesFor()
     * @param  Collection<int, UpiId>  $ownIds  from OwnUpiIds
     * @return array{ledger_account_id: int, category_source: CategorySource}
     */
    public function choose(BankAccount $account, Direction $direction, string $narration, ?Merchant $merchant, Collection $rules, Collection $ownIds): array
    {
        $other = $this->own->otherAccount($ownIds, $account, $narration);

        if ($other !== null) {
            return ['ledger_account_id' => $other->ledger_account_id, 'category_source' => CategorySource::Transfer];
        }

        if ($merchant?->defaultCategory?->accepts($direction)) {
            return ['ledger_account_id' => $merchant->default_ledger_account_id, 'category_source' => CategorySource::Merchant];
        }

        $rule = $rules->first(fn (CategorizationRule $rule) => $rule->ledgerAccount->accepts($direction) && $rule->matches($narration));

        if ($rule !== null) {
            return ['ledger_account_id' => $rule->ledger_account_id, 'category_source' => CategorySource::Rule];
        }

        return ['ledger_account_id' => $this->uncategorized($account->user_id, $direction), 'category_source' => CategorySource::None];
    }

    private function uncategorized(int $userId, Direction $direction): int
    {
        return LedgerAccount::where('user_id', $userId)->system(SystemAccount::uncategorized($direction))->valueOrFail('id');
    }
}
