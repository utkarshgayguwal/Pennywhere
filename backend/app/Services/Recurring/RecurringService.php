<?php

namespace App\Services\Recurring;

use App\Enums\AccountSubtype;
use App\Enums\AccountType;
use App\Enums\Direction;
use App\Enums\Frequency;
use App\Enums\RecurringKind;
use App\Enums\RecurringStatus;
use App\Exceptions\ConflictException;
use App\Models\BankTransaction;
use App\Models\LedgerAccount;
use App\Models\RecurringItem;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecurringService
{
    public function __construct(private readonly RecurringDetector $detector) {}

    /** @return Collection<int, RecurringItem> the largest monthly cost first */
    public function listFor(User $user): Collection
    {
        return $user->recurringItems()
            ->with('merchant', 'payments')
            ->get()
            ->sort(fn (RecurringItem $a, RecurringItem $b) => $b->monthlyAmount()->compareTo($a->monthlyAmount()) ?: $a->id <=> $b->id)
            ->values();
    }

    /**
     * Adds new payments to the items they belong to, then looks for payments that have started to repeat.
     * What it finds waits for the user's answer.
     */
    public function refresh(User $user): void
    {
        DB::transaction(function () use ($user): void {
            // Two refreshes at the same moment would suggest everything twice.
            User::whereKey($user->id)->lockForUpdate()->first();

            $items = $user->recurringItems()->with('payments')->whereNot('status', RecurringStatus::Ended)->get()->groupBy('merchant_id');

            $this->guessKindsAgain($user);

            foreach ($this->freePayments($user)->groupBy('merchant_id') as $merchantId => $payments) {
                foreach ($items[$merchantId] ?? [] as $item) {
                    $payments = $this->attach($item, $payments);
                }

                $this->suggest($user, $merchantId, $payments);
            }
        });
    }

    public function startFrom(BankTransaction $payment, Frequency $frequency, ?RecurringKind $kind): RecurringItem
    {
        $payment->load('bankAccount.user', 'journalEntry.lines.ledgerAccount', 'recurringItem');
        $category = $payment->currentCategory();

        if ($payment->direction !== Direction::Out || ! self::canRepeat($category)) {
            throw new ConflictException('Only spending, investments and loan payments can be recurring.');
        }

        if ($payment->merchant_id === null) {
            throw new ConflictException('This transaction names no shop or person, so the next payment could not be recognised.');
        }

        if ($payment->recurringItem?->status === RecurringStatus::Active) {
            throw new ConflictException('This is already one of your recurring payments.');
        }

        return DB::transaction(function () use ($payment, $frequency, $kind, $category): RecurringItem {
            $user = $payment->bankAccount->user;
            $item = $payment->recurringItem ?? $user->recurringItems()->make(['merchant_id' => $payment->merchant_id]);
            $item->fill(['kind' => $kind ?? RecurringKind::guess($category), 'frequency' => $frequency, 'status' => RecurringStatus::Active])->save();
            $payment->update(['recurring_item_id' => $item->id]);
            $this->refresh($user);

            return $item;
        });
    }

    /** The user may have chosen a category since a suggestion was made. */
    private function guessKindsAgain(User $user): void
    {
        $suggestions = $user->recurringItems()
            ->where('status', RecurringStatus::Suggested)
            ->with('payments.bankAccount', 'payments.journalEntry.lines.ledgerAccount')
            ->get();

        foreach ($suggestions as $item) {
            $item->update(['kind' => RecurringKind::guess($item->lastPayment()->currentCategory())]);
        }
    }

    /**
     * Payments that are in the ledger and belong to no item yet. Moving money to a card, cash or an own
     * account is left out: it is not a cost that repeats, but the same money in another place.
     *
     * @return Collection<int, BankTransaction> oldest first
     */
    private function freePayments(User $user): Collection
    {
        return BankTransaction::query()
            ->where('user_id', $user->id)
            ->where('direction', Direction::Out)
            ->whereNotNull('journal_entry_id')
            ->whereNotNull('merchant_id')
            ->whereNull('recurring_item_id')
            ->with('bankAccount', 'journalEntry.lines.ledgerAccount')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (BankTransaction $payment) => self::canRepeat($payment->currentCategory()))
            ->values();
    }

    public static function canRepeat(LedgerAccount $category): bool
    {
        return $category->type === AccountType::Expense || in_array($category->subtype, [AccountSubtype::Investment, AccountSubtype::Loan], true);
    }

    /**
     * @param  Collection<int, BankTransaction>  $payments  oldest first
     * @return Collection<int, BankTransaction> the ones that do not belong to the item
     */
    private function attach(RecurringItem $item, Collection $payments): Collection
    {
        // From the known payments outwards: later ones in order, then earlier ones from an older statement backwards.
        foreach ([$payments, $payments->reverse()] as $ordered) {
            foreach ($ordered as $payment) {
                if ($payment->recurring_item_id === null && $this->belongs($item, $payment)) {
                    $payment->update(['recurring_item_id' => $item->id]);
                    $item->load('payments');
                }
            }
        }

        return $payments->filter(fn (BankTransaction $payment) => $payment->recurring_item_id === null)->values();
    }

    /** Whether a payment comes about when the item expects one, for about the same amount. */
    private function belongs(RecurringItem $item, BankTransaction $payment): bool
    {
        $date = $payment->transaction_date->toImmutable();
        $first = $item->payments->first();
        $last = $item->payments->last();
        [$nearest, $direction] = $date > $last->transaction_date ? [$last, 1] : [$first, -1];

        if (($date >= $first->transaction_date && $date <= $last->transaction_date) || ! RecurringDetector::isClose($nearest->amount, $payment->amount)) {
            return false;
        }

        $start = $nearest->transaction_date->toImmutable();

        for ($count = 1; ; $count++) {
            // Negative while the payment lies beyond the expected date.
            $early = (int) $date->diffInDays($item->frequency->step($start, $count * $direction)) * $direction;

            if (abs($early) <= $item->frequency->tolerance()) {
                return true;
            }

            if ($early > 0) {
                return false;
            }
        }
    }

    /** @param Collection<int, BankTransaction> $payments oldest first */
    private function suggest(User $user, int $merchantId, Collection $payments): void
    {
        if ($payments->count() < 2) {
            return;
        }

        $kind = RecurringKind::guess($payments->last()->currentCategory());

        foreach ($this->detector->find($payments->all(), $kind) as $found) {
            $item = $user->recurringItems()->create([
                'merchant_id' => $merchantId,
                'kind' => $kind,
                'frequency' => $found['frequency'],
                'status' => RecurringStatus::Suggested,
            ]);
            BankTransaction::whereKey(array_column($found['payments'], 'id'))->update(['recurring_item_id' => $item->id]);
        }
    }

    /**
     * What all active items cost in an average month.
     *
     * @param  Collection<int, RecurringItem>  $items  with their payments
     */
    public static function monthlyTotal(Collection $items): BigDecimal
    {
        return $items
            ->where('status', RecurringStatus::Active)
            ->reduce(fn (BigDecimal $sum, RecurringItem $item) => $sum->plus($item->monthlyAmount()), BigDecimal::of('0.00'));
    }
}
