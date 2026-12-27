<?php

namespace App\Services\Alerts\Checks;

use App\Enums\AccountSubtype;
use App\Enums\Direction;
use App\Enums\RecurringStatus;
use App\Models\BankTransaction;
use App\Models\User;
use App\Services\Reports\Period;
use Illuminate\Database\Eloquent\Builder;

/** One payment of the last weeks was large, so the user can see whether it was really theirs. */
class LargePaymentCheck implements AlertCheck
{
    private const int DAYS_BACK = 60;

    private const int MOST = 20;

    public function find(User $user, ?string $limit): array
    {
        return BankTransaction::where('user_id', $user->id)
            ->where('direction', Direction::Out)
            ->where('amount', '>=', $limit)
            ->where('transaction_date', '>=', Period::today()->subDays(self::DAYS_BACK)->toDateString())
            // Not to another account of their own.
            ->whereHas('journalEntry.lines.ledgerAccount', fn (Builder $account) => $account->whereNull('subtype')->orWhereNot('subtype', AccountSubtype::Bank))
            // A known SIP or rent is no surprise.
            ->whereDoesntHave('recurringItem', fn (Builder $item) => $item->where('status', RecurringStatus::Active))
            ->with('merchant')
            ->latest('transaction_date')
            ->latest('id')
            ->limit(self::MOST)
            ->get()
            ->mapWithKeys(fn (BankTransaction $payment) => ["large:{$payment->id}" => [
                'name' => $payment->merchant?->name,
                'date' => $payment->transaction_date->toDateString(),
                'amount' => $payment->amount,
            ]])
            ->all();
    }
}
