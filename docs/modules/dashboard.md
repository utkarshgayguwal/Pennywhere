# Dashboard

**In one sentence:** blocks that add up your ledger for the period you choose.

## The blocks

| Block | What it shows | How it is worked out |
| --- | --- | --- |
| Spent | Money that is gone | All spending categories, less refunds |
| Earned | Income | All income categories |
| Invested | Funds, stocks, deposits | Counted apart, because you still own it |
| Free to spend | What you can still use | See the sum below |
| Fixed monthly outflow | What leaves every month | From [Recurring payments](recurring.md) |
| Budgets | The five closest to their limit | From [Budgets](budgets.md) |
| Goals | What you save for, the nearest date first, five at most | From [Goals](goals.md), always as of today |
| Net worth | What you own less what you owe, with a line of the last 12 months | From [Net worth](net-worth.md), always as of today |
| Loans | What you still owe, and when each loan ends | From [Loans](loans.md), always as of today |
| Who owes what | The five largest amounts between you and other people | From [Who owes what](people.md), always as of today |
| Forecast | What your bank accounts will probably hold in the next 3 months | From [Forecast](forecast.md), always from today on |
| Alerts | The first five alerts you have not read | From [Alerts](alerts.md), always about now |
| Money story | The period in a few sentences | Fixed rules pick the facts. No AI |
| Income and spending by month | Bars, at least six months | Click a month to open it |
| Spending by category | A ring and a list | Click a category for its sub-categories |
| Needs review | Payments without a category | Opens them in the list |

**Free to spend**, with an example:

| | |
| --- | --- |
| Earned | ₹50,000 |
| less spent | ₹20,000 |
| less invested | ₹5,000 |
| less paid on loans | ₹4,000 |
| less lent to people | ₹2,000 |
| less recurring payments still due | ₹1,000 |
| **Free to spend** | **₹18,000** |

The line for people shows only when there is something. When more came from them than went to them, it is “Got back or borrowed” and is added instead.

## How it works

1. You pick a month, quarter, 6 months, year or your own dates. “6 months” is the last six calendar months.
2. Each block asks the server for its own numbers, so one slow or broken block doesn't stop the others.
3. The server adds up the ledger and sends finished amounts. The browser only shows them.
4. “Edit layout” moves, resizes, adds and removes blocks. Your layout is saved to your account.

## Rules worth knowing

- **Comparing is fair.** On 10 April the app compares 1 to 10 April with 1 to 10 March. Ten days against a whole month would always look like a saving.
- **Not counted as spending:** transfers between your accounts, investments, cash withdrawals, card bills and money you lent. Only what you then buy counts.
- “Today” is the day in India, whatever the clock of the server says.
- New blocks don't appear by themselves on a layout that you already have. Add them with “Edit layout”.

## Where it is in the code

| Part | File |
| --- | --- |
| One class per block | `backend/app/Widgets/`, listed in `backend/app/Enums/WidgetType.php` |
| Adding up | `backend/app/Services/Reports/LedgerTotals.php` |
| Periods and comparisons | `backend/app/Services/Reports/Period.php` |
| Layout | `backend/app/Services/Dashboards/DashboardService.php` |
| Screen | `frontend/src/features/dashboard/`, one component per block in `frontend/src/widgets/` |
| Tables | `dashboards`, `dashboard_widgets` |

## Questions you may be asked

**How would you add a block?** One class on the server that returns its numbers, one component that draws them, and a line in the list of types.

**Why does cash I took from an ATM not show as spending?** It only moved from the bank to your pocket. Add an entry when you spend it, or file the withdrawal under a spending category if you don't want to track cash.
