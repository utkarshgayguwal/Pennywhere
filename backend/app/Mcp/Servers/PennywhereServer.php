<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\BudgetTotals;
use App\Mcp\Tools\CategoryTotals;
use App\Mcp\Tools\ComparePeriods;
use App\Mcp\Tools\ForecastTotals;
use App\Mcp\Tools\GoalTotals;
use App\Mcp\Tools\LoanExtra;
use App\Mcp\Tools\LoanTotals;
use App\Mcp\Tools\MonthlyTotals;
use App\Mcp\Tools\NetWorthTotals;
use App\Mcp\Tools\PeriodTotals;
use App\Mcp\Tools\RecordsStatus;
use App\Mcp\Tools\RecurringTotals;
use App\Mcp\Tools\TagTotals;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * What an AI app can ask about one user's money. Every tool only reads, and extends MoneyTool.
 */
#[Name('Pennywhere')]
#[Version('1.1.0')]
#[Instructions(<<<'TEXT'
    Totals from the user's own ledger, in Indian rupees. Everything here only reads.
    Use the amounts as they are and don't work out sums yourself: ask for the period or the comparison you need.
    Investments and transfers between own accounts are not spending, and refunds are not income.
    "newest_bank_payment" is the last day a bank statement covers. When the period goes past it, say that statements may be missing.
    Single payments, shops and people are not available here. Say so when asked, and point to the Transactions screen of Pennywhere.
    TEXT)]
class PennywhereServer extends Server
{
    protected array $tools = [
        PeriodTotals::class,
        CategoryTotals::class,
        ComparePeriods::class,
        RecurringTotals::class,
        BudgetTotals::class,
        MonthlyTotals::class,
        NetWorthTotals::class,
        GoalTotals::class,
        LoanTotals::class,
        LoanExtra::class,
        ForecastTotals::class,
        TagTotals::class,
        RecordsStatus::class,
    ];
}
