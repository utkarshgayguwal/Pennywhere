<?php

namespace App\Enums;

use App\Services\Alerts\Checks\AlertCheck;
use App\Services\Alerts\Checks\BudgetCheck;
use App\Services\Alerts\Checks\GoalCheck;
use App\Services\Alerts\Checks\LargePaymentCheck;
use App\Services\Alerts\Checks\LowBalanceCheck;
use App\Services\Alerts\Checks\MissedPaymentCheck;
use App\Services\Alerts\Checks\OldStatementCheck;
use App\Services\Alerts\Checks\PaymentDueCheck;
use App\Services\Alerts\Checks\PriceRiseCheck;

/** The kinds of alert, the most urgent first. */
enum AlertType: string
{
    case LowBalance = 'low_balance';
    case PaymentDue = 'payment_due';
    case Budget = 'budget';
    case LargePayment = 'large_payment';
    case PriceRise = 'price_rise';
    case MissedPayment = 'missed_payment';
    case GoalBehind = 'goal_behind';
    case OldStatement = 'old_statement';

    /** @return class-string<AlertCheck> */
    public function check(): string
    {
        return match ($this) {
            self::LowBalance => LowBalanceCheck::class,
            self::PaymentDue => PaymentDueCheck::class,
            self::Budget => BudgetCheck::class,
            self::LargePayment => LargePaymentCheck::class,
            self::PriceRise => PriceRiseCheck::class,
            self::MissedPayment => MissedPaymentCheck::class,
            self::GoalBehind => GoalCheck::class,
            self::OldStatement => OldStatementCheck::class,
        };
    }

    /** Rupees, days or percent. Null when there is nothing to choose. */
    public function startingLimit(): ?string
    {
        return match ($this) {
            self::LowBalance => '1000.00',
            self::PaymentDue => '3.00',
            self::Budget => '80.00',
            self::LargePayment => '10000.00',
            self::OldStatement => '40.00',
            self::PriceRise, self::MissedPayment, self::GoalBehind => null,
        };
    }

    /** @return list<string> */
    public function limitRules(): array
    {
        return match ($this) {
            self::LowBalance => ['required', 'decimal:0,2', 'gte:0', 'max:9999999999999'],
            self::LargePayment => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            self::PaymentDue => ['required', 'integer', 'between:1,31'],
            self::Budget => ['required', 'integer', 'between:1,100'],
            self::OldStatement => ['required', 'integer', 'between:7,365'],
            self::PriceRise, self::MissedPayment, self::GoalBehind => ['prohibited'],
        };
    }
}
