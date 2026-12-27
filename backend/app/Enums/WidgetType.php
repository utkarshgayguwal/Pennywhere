<?php

namespace App\Enums;

use App\Widgets\AlertsWidget;
use App\Widgets\BudgetsWidget;
use App\Widgets\CategoriesWidget;
use App\Widgets\EarnedWidget;
use App\Widgets\FixedOutflowWidget;
use App\Widgets\ForecastWidget;
use App\Widgets\FreeToSpendWidget;
use App\Widgets\GoalsWidget;
use App\Widgets\InvestedWidget;
use App\Widgets\LoansWidget;
use App\Widgets\MoneyStoryWidget;
use App\Widgets\MonthsWidget;
use App\Widgets\NeedsReviewWidget;
use App\Widgets\NetWorthWidget;
use App\Widgets\PeopleWidget;
use App\Widgets\SpentWidget;
use App\Widgets\Widget;

/** The kinds of dashboard block. */
enum WidgetType: string
{
    case Spent = 'spent';
    case Earned = 'earned';
    case Invested = 'invested';
    case FreeToSpend = 'free_to_spend';
    case FixedOutflow = 'fixed_outflow';
    case Budgets = 'budgets';
    case Goals = 'goals';
    case NetWorth = 'net_worth';
    case Loans = 'loans';
    case People = 'people';
    case Forecast = 'forecast';
    case Alerts = 'alerts';
    case MoneyStory = 'money_story';
    case Months = 'months';
    case Categories = 'categories';
    case NeedsReview = 'needs_review';

    /** @return class-string<Widget> */
    public function widget(): string
    {
        return match ($this) {
            self::Spent => SpentWidget::class,
            self::Earned => EarnedWidget::class,
            self::Invested => InvestedWidget::class,
            self::FreeToSpend => FreeToSpendWidget::class,
            self::FixedOutflow => FixedOutflowWidget::class,
            self::Budgets => BudgetsWidget::class,
            self::Goals => GoalsWidget::class,
            self::NetWorth => NetWorthWidget::class,
            self::Loans => LoansWidget::class,
            self::People => PeopleWidget::class,
            self::Forecast => ForecastWidget::class,
            self::Alerts => AlertsWidget::class,
            self::MoneyStory => MoneyStoryWidget::class,
            self::Months => MonthsWidget::class,
            self::Categories => CategoriesWidget::class,
            self::NeedsReview => NeedsReviewWidget::class,
        };
    }

    /** The size it has on a new dashboard. The starter dashboard holds every kind, in this order. */
    public function startingSize(): WidgetSize
    {
        return match ($this) {
            self::Spent, self::Earned, self::Invested => WidgetSize::Small,
            self::FreeToSpend, self::FixedOutflow, self::Months, self::Categories => WidgetSize::Medium,
            self::Budgets, self::Goals, self::NetWorth, self::Loans, self::People, self::Forecast, self::Alerts, self::MoneyStory, self::NeedsReview => WidgetSize::Large,
        };
    }
}
