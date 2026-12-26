<?php

namespace App\Enums;

/** The kinds of dashboard block. */
enum WidgetType: string
{
    case Spent = 'spent';
    case Earned = 'earned';
    case Invested = 'invested';
    case Months = 'months';
    case Categories = 'categories';
    case NeedsReview = 'needs_review';

    /** The size it has on a new dashboard. The starter dashboard holds every kind, in this order. */
    public function startingSize(): WidgetSize
    {
        return match ($this) {
            self::Spent, self::Earned, self::Invested => WidgetSize::Small,
            self::Months, self::Categories => WidgetSize::Medium,
            self::NeedsReview => WidgetSize::Large,
        };
    }
}
