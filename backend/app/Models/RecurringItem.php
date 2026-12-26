<?php

namespace App\Models;

use App\Enums\Frequency;
use App\Enums\RecurringKind;
use App\Enums\RecurringStatus;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A payment that repeats, such as a SIP or a subscription. Its amount and its next date are worked out
 * from the payments themselves, so they can't go out of date.
 */
#[Fillable(['user_id', 'merchant_id', 'kind', 'frequency', 'status'])]
class RecurringItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kind' => RecurringKind::class, 'frequency' => Frequency::class, 'status' => RecurringStatus::class];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return HasMany<BankTransaction, $this> oldest first */
    public function payments(): HasMany
    {
        return $this->hasMany(BankTransaction::class)->orderBy('transaction_date')->orderBy('id');
    }

    public function lastPayment(): BankTransaction
    {
        return $this->payments->last();
    }

    /** What the next payment will probably be: the same as the last one. */
    public function amount(): BigDecimal
    {
        return BigDecimal::of($this->lastPayment()->amount);
    }

    public function monthlyAmount(): BigDecimal
    {
        return $this->frequency->perMonth($this->amount());
    }

    /** How much more the last payment was than the one before. Bills go up and down, so they have no price rise. */
    public function priceRise(): ?BigDecimal
    {
        if ($this->payments->count() < 2 || $this->kind === RecurringKind::Bill) {
            return null;
        }

        $rise = $this->amount()->minus($this->payments[$this->payments->count() - 2]->amount);

        return $rise->isPositive() ? $rise : null;
    }

    public function dueDate(int $paymentsLater = 1): CarbonImmutable
    {
        return $this->frequency->step($this->lastPayment()->transaction_date->toImmutable(), $paymentsLater);
    }
}
